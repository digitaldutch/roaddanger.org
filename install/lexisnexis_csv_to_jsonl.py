"""
Converts the Lexis Nexis csv of the students (analysis_corpus_2024.csv) to a file with one article per line (json),
for install/import_lexisnexis_csv.php.

Only the article is taken from the csv (title, text, outlet, publication date). The crash is read from the text by the AI
of the site. What the students found (crash event, date, place) is only a hint to check the AI and to group the articles:
- Events with articles that are near-identical, or on the same day within 5 km with the same text, are joined.
- Events that look wrong (articles far apart, more than a day apart, other number of dead) or that may be the same as
  another event get an eventflag: they are not grouped, and every article is checked on its own.

  python lexisnexis_csv_to_jsonl.py analysis_corpus_2024.csv articles.jsonl
"""
import ast, csv, collections, json, math, re, sys
from datetime import date

csv.field_size_limit(10**9)


def first_outlet(text):
  match = re.search(r"'([^']+)'", text)
  return match.group(1) if match else ''


def distance_km(a, b):
  lat1, lon1, lat2, lon2 = map(math.radians, (a[0], a[1], b[0], b[1]))
  h = math.sin((lat2 - lat1) / 2) ** 2 + math.cos(lat1) * math.cos(lat2) * math.sin((lon2 - lon1) / 2) ** 2
  return 12742 * math.asin(math.sqrt(h))


def day(row):
  return date.fromisoformat(row['crash_date']).toordinal()


def point(row):
  return (float(row['latitude']), float(row['longitude'])) if row['latitude'] else None


def normalize(text):
  return re.sub(r'\W+', ' ', text.lower()).strip()


def group_events(rows):
  """Returns the group of each article (joined events) and the reason to doubt a group (or None)."""
  parent = {}

  def find(x):
    parent.setdefault(x, x)
    while parent[x] != x:
      parent[x] = parent[parent[x]]
      x = parent[x]
    return x

  def join(a, b):
    parent[find(a)] = find(b)

  for row in rows:
    find(row['crash_event_id'])

  # Near-identical articles are the same crash, also when the students gave them another event
  by_start = collections.defaultdict(list)
  for row in rows:
    by_start[normalize(row['body'])[:200]].append(row['crash_event_id'])
  for events in by_start.values():
    for other in events[1:]:
      join(events[0], other)

  # The same day (or the next), close, same text and the same number of dead
  for row in rows:
    row['_words'] = set(normalize(row['body'])[:1500].split())
    row['_point'] = point(row)
    row['_day'] = day(row)
  located = sorted((r for r in rows if r['_point']), key=lambda r: r['_day'])
  maybe = []
  for i, a in enumerate(located):
    for b in located[i + 1:]:
      if b['_day'] - a['_day'] > 1:
        break
      if find(a['crash_event_id']) == find(b['crash_event_id']):
        continue
      km = distance_km(a['_point'], b['_point'])
      if km > 25:
        continue
      similarity = len(a['_words'] & b['_words']) / len(a['_words'] | b['_words'])
      if similarity <= 0.5:
        continue
      if km <= 5 and a['n_dead'] == b['n_dead']:
        join(a['crash_event_id'], b['crash_event_id'])
      else:
        maybe.append((a['crash_event_id'], b['crash_event_id'], km))

  groups = collections.defaultdict(list)
  for row in rows:
    groups[find(row['crash_event_id'])].append(row)

  doubt = {}
  for key, members in groups.items():
    reasons = []
    if len(members) > 1:
      far = max((distance_km(a['_point'], b['_point']) for i, a in enumerate(members) for b in members[i + 1:] if a['_point'] and b['_point']), default=0)
      days = max(r['_day'] for r in members) - min(r['_day'] for r in members)
      if far > 0.5:
        reasons.append('articles %.1f km apart' % far)
      if days > 1:
        reasons.append('articles %d days apart' % days)
      if len({r['n_dead'] for r in members}) > 1:
        reasons.append('different number of dead')
    if reasons:
      doubt[key] = '; '.join(reasons)
  for a, b, km in maybe:
    note = 'may be the same crash as event %s (%.1f km)' % (b, km)
    doubt[find(a)] = (doubt.get(find(a), '') + '; ' + note).strip('; ')
    doubt[find(b)] = (doubt.get(find(b), '') + '; ' + 'may be the same crash as event %s (%.1f km)' % (a, km)).strip('; ')

  return find, doubt


def main(path_in, path_out):
  with open(path_in, encoding='utf-8', newline='') as f_in:
    rows = list(csv.DictReader(f_in))

  find, doubt = group_events(rows)

  with open(path_out, 'w', encoding='utf-8') as f_out:
    for row in rows:
      group = find(row['crash_event_id'])
      article = {
        'source': 'lexisnexis',
        'externalid': row['article_id'],
        'title': row['title'],
        'alltext': row['body'],
        'date': row['pub_date'] + 'T00:00:00',
        'sitename': first_outlet(row['outlet']),
        'url': '',
        'urlimage': '',
        'event': group,
        'eventflag': doubt.get(group, ''),
        'hint': {
          'date': row['crash_date'],
          'latitude': float(row['latitude']) if row['latitude'] else None,
          'longitude': float(row['longitude']) if row['longitude'] else None,
        },
      }
      f_out.write(json.dumps(article, ensure_ascii=False) + '\n')

  events_before = len({r['crash_event_id'] for r in rows})
  events_after = len({find(r['crash_event_id']) for r in rows})
  flagged = sum(1 for r in rows if find(r['crash_event_id']) in doubt)
  print('%d articles written. Events of the students: %d, after joining: %d. Articles in an event to doubt: %d' % (len(rows), events_before, events_after, flagged))


if __name__ == '__main__':
  if len(sys.argv) != 3:
    sys.exit(__doc__)
  main(sys.argv[1], sys.argv[2])
