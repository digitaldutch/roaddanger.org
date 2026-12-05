-- The website says crash, not accident. French and Spanish: the texts that still said accident / accidente now use the
-- words of the key crash in that language (fr: crash, plural crashs; es: choque). German is not done yet.
-- For a website that already exists: run this once. Running it again changes nothing.
-- This file is UTF-8: do not run it in a Windows console with the mysql client (see add_translation_statistics_general.sql).

-- French
UPDATE languages SET translations = JSON_SET(translations,
  '$.delete_crash', 'supprimer le crash',
  '$.no_merge_crash_selected', 'aucun crash fusionné sélectionné',
  '$.exclude_unilateral', 'exclure les crashs unilatéraux',
  '$.merge_crashes_explanation', 'Le crash du haut est supprimé. Ses articles passent au crash que vous gardez.',
  '$.merge_remove_crash', 'Crash à supprimer',
  '$.merge_keep_crash', 'Crash à conserver',
  '$.merge_select_crash', 'Cliquez en dessous sur le crash de la liste que vous voulez conserver.',
  '$.merge_swap', 'Échanger : garder le crash du haut et supprimer l''autre',
  '$.merge_no_similar', 'Aucun crash similaire trouvé. Cherchez un crash ci-dessus.',
  '$.add_article_to_this_crash', 'Ajouter l''article à ce crash',
  '$.add_article_to_found_crash_question', 'Ajouter cet article au crash existant ? Les données de ce crash ne changent pas.',
  '$.merge_article_header', 'Comparer avec les crashs existants',
  '$.merge_article_explanation', 'Choisissez le crash dont parle cet article, ou retournez au formulaire s''il n''y a pas de correspondance',
  '$.merge_pick_crash', 'Le crash de cet article',
  '$.merge_select_crash_article', 'Cliquez ci-dessous dans la liste sur le crash dont parle cet article',
  '$.stats_articles_per_crash', 'Articles par crash',
  '$.recent_crashes', 'crashs récents'
) WHERE id = 'fr';

-- Spanish
UPDATE languages SET translations = JSON_SET(translations,
  '$.add_new_crash', 'añadir nuevo choque',
  '$.add_article_to_this_crash', 'Añadir artículo a este choque',
  '$.add_article_to_found_crash_question', '¿Añadir este artículo al choque existente? Los datos de ese choque no cambian.',
  '$.merge_article_header', 'Comparar con choques existentes',
  '$.merge_article_explanation', 'Elija el choque del que trata este artículo o vuelva al formulario si no hay coincidencia',
  '$.merge_pick_crash', 'El choque de este artículo',
  '$.merge_select_crash_article', 'Haga clic abajo, en la lista, en el choque del que trata este artículo',
  '$.stats_articles_per_crash', 'Artículos por choque'
) WHERE id = 'es';
