# Changelog

25 december 2026 v957:
- Child victims: no button for the year 0 if a crash has no valid date.

25 december 2026 v956:
- Child victims: a row of years to start the list at a year, for example /child_victims?country=nl&year=2022.
- Child victims: injured is orange everywhere, clearer filter buttons, and more room for the headlines in the list.
- Child victims and general statistics: orange bars for injured, and numbers and dates in the language of the page.

24 december 2026 v955:
- New icons for children who died (child with a cross) and injured children (child with a drop), on child victims, general statistics and the year overview.
  - New files images/childdead_white.svg and images/childinjured_white.svg.

23 december 2026 v954:
- New script install/refresh_article_images.php: finds articles with an image that does not work anymore and gets the new image url from the article page.
  - The dry run makes a list and a page with the new images. --apply saves them and --revert puts the old urls back.

23 december 2026 v953:
- Fetching an article: a warning if the link leads to the home page or an error page. The fields of an existing article are not changed then.
  - Run install/add_translation_article_page_not_found.sql, before uploading this version.

23 december 2026 v952:
- Child victims and general statistics: corrected texts, for example the plural of dead and injured in Spanish and French, and the German title.
- French: the kick scooter is now "trottinette", so it is not the same as the motor scooter.
  - Run install/update_child_victims_info.sql again, before uploading this version.

23 december 2026 v951:
- Child victims: the country is in the top bar, and you can choose another one there.
- Child victims: introduction text in Spanish and French, and the correct plural in the year totals.
  - Run install/update_child_victims_info.sql (again).

23 december 2026 v950:
- Child victims: how the children travelled and the counterparties, as bars with the dead and injured. They follow the filter.

23 december 2026 v949:
- Child victims: new layout. New file child_victims.css.
  - The list only shows crashes in which a child was killed or injured. Crashes with only uninjured children are gone.
  - Totals at the top and per year, and icons for how the child travelled and the counterparty.
  - Buttons with text for the filter, the whole headline on a phone, and rows that open in a new tab with ctrl+click.
- The links to the about page work again on the pages child victims and counterparty.
  - Run install/update_child_victims_info.sql once.

23 december 2026 v948:
- Year overview: the year is in the top bar, next to the country, so it stays visible while scrolling.
  - Another year shows the same section of the page.
- Menu: the year overview is the first item of graphs and statistics.

23 december 2026 v947:
- Statistics and year overview: the victims come before the articles in the cards at the top.
  - The number of articles with a score and the articles per crash are in the articles card.

23 december 2026 v946:
- Security: the reframe page loads Tailwind and html2canvas from this website, not from other servers. New files scripts/tailwind.js and scripts/html2canvas.min.js.
- Removed files that were not used: scripts/lib_autolink.php and scripts/PHPMailer/SMTP.php.

23 december 2026 v945:
- Security: updated PHPMailer (6.8.0 to 7.5.0) and marked (1.2.7 to 18.4.4).
- Security: the password reset email goes to the address in the database, not to the address that the visitor typed.

23 december 2026 v944:
- Security: visitors do not see database errors anymore. The details are in the error log.
- Security: documents, log files and the folder workers cannot be opened by visitors. New file workers/.htaccess.
- Security: the language in the cookie is checked and escaped.

23 december 2026 v943:
- Security: a new password logs out all other browsers. Everyone without "stay logged in" has to log in again once.
- Security: a wrong login token does not delete the saved login of a user anymore.

23 december 2026 v942:
- README: what is needed to run Chromium, and the Mapbox token for the maps.

23 december 2026 v941:
- Security: the headless browser is only used for logged-in users, runs in its sandbox, and cannot reach internal addresses.
  - New file general/browser_proxy.php: all traffic of the browser goes through it.
  - The sandbox needs `loginctl enable-linger <user>` on the server. See config.php.
- Security: one request loads at most 3000 crashes.
- Security: no HTML in translations.

23 december 2026 v940:
- Statistics and year overview: cards with the number of children killed and injured.

23 december 2026 v939:
- Year overview: the key figures are cards with icons, like on the statistics page.

22 december 2026 v938:
- Statistics: icons above the numbers. People killed and injured have the colors of the map.

22 december 2026 v937:
- Statistics: people killed are red in the charts, like on the map. The charts have a dark background, like on the year overview.

22 december 2026 v936:
- Crash window: logged-in users see the full text of the articles right away. Visitors still get the summary with the button "Show full text".

22 december 2026 v935:
- Map: crashes with people injured are orange, like on the year overview, so people killed stand out.
- Year overview: a crash on the map opens in the same tab, so the back button works. Going back shows the map as it was.

22 december 2026 v934:
- Year overview, crash locations: click the legend to show or hide the crashes with people killed, people injured, or no one killed or injured. The legend also has the number of crashes.

22 december 2026 v933:
- Map and year overview: a tooltip when the mouse is on a crash, and a click opens a small popup with the headline, people and photo. The button in it opens the crash.
  - Several crashes at exactly the same place: the popup has arrows to go through them. Before, only the top one could be opened.
  - Map: a circle with a number says how many crashes it has and that a click zooms in.
- Map: crashes without people killed or injured are blue, like on the year overview.
  - New texts: run install/add_translation_map_popup.sql once before uploading this version.

22 december 2026 v932:
- Fixed: the year overview showed an error for a country without scored articles in that year. Without crashes it now says so.
  - The same error is fixed on the questionnaires page.

22 december 2026 v931:
- Fixed: the filter for unilateral crashes on the questionnaires page was saved the wrong way round in the address, so it changed when the page was loaded again.

22 december 2026 v930:
- World is the address without a country: roaddanger.org/map instead of roaddanger.org/map?country=un.
- Fixed: the country menu did not work on the research pages since v928.

22 december 2026 v929:
- The link to the about page in the introduction text no longer goes to the old address nl.roaddanger.org.
  - Run install/fix_about_link.sql once.

22 december 2026 v928:
- The country is no longer a subdomain but part of the address: roaddanger.org/map?country=nl instead of nl.roaddanger.org/map. A new country needs no certificate or DNS anymore.
  - The website remembers the last country in a cookie. Pages with a country show it in the address bar, so a copied link shows the same to somebody else.
  - The old addresses are redirected. Bookmarks for adding an article that were made on an old address still work.

22 december 2026 v927:
- Three new countries: Italy, New Zealand and Slovakia. Their crashes were stored with the country World.
  - Run install/add_countries_it_nz_sk.sql once, after the certificate of the website has the subdomains it, nz and sk.

22 december 2026 v926:
- Map: the bar above the map shows the dead and injured with the icons of the map. The injured are now also visible on a phone.

22 december 2026 v925:
- Map: a bar above the map with the crashes, dead and injured of the selected country, with the filters of the map. A click opens the statistics.
- Map: crashes outside the selected country have a softer color. A circle with a number no longer mixes crashes in and outside that country.
- Map: the same grey map as in the year overview. Choosing another country moves the map to that country.
  - New texts: run install/add_translation_map_country_stats.sql once before uploading this version.

22 december 2026 v924:
- Saving a crash: the website checks with HERE if the pin is in the country of the crash. If not, it asks: change the pin or the country, or save anyway. Only for a new crash or when the place or country changed. If HERE does not answer, the crash is saved as before.
  - Import API: a crash with a place in another country is saved without the place, with a message in the answer. The AI task that fills places skips a place in another country.
  - New texts: run install/add_translation_pin_in_other_country.sql once before uploading this version.

22 december 2026 v923:
- Year overview, crash locations: the dot with the tear (people injured) is orange, so crashes with people killed stand out.

22 december 2026 v922:
- Year overview, crash locations: crashes with people injured have a white tear in a red dot, like on the map page. Blue dots are crashes without people killed or injured.

22 december 2026 v921:
- Year overview: "Scored by" moved from the key figures to a part of its own at the bottom (12), with its own CSV. It is no longer in the CSV of the key figures.

22 december 2026 v920:
- Year overview, crash locations: crashes with people killed have a white cross in a red dot, like on the map page.

22 december 2026 v919:
- Year overview, articles per outlet: the list no longer has its own scroll box, which caught the scrolling of the page. It shows the first 15 outlets, with a button to show all.

22 december 2026 v918:
- Menu: the year overview moved from Research to Graphs and statistics. Its address is now /statistics/year_overview. Links to the old address still work.

22 december 2026 v917:
- Research, year overview: visitors only choose the year. The country is chosen in the header, like on other pages. The custom period, the questionnaire and the minimum number of articles per outlet are no longer on the page. The current year is shown as "so far".
  - Questionnaires, Setup: new tab Year overview, where administrators choose the questionnaire and the minimum number of articles per outlet for all visitors.
  - New table settings: run install/add_table_settings.sql once before uploading this version. It selects the questionnaire of the UvA paper. Also in install/createdatabase.sql.

18 december 2026 v916:
- AI tasks page in batches. New batch: choose what the AI does, the model (default: the model of the prompt), filters (country, crash dates, source, humans) and the number. Count shows how many articles there are and an estimate of the cost and time. The page shows each batch with progress, errors, cost and the time left, with Pause, Continue, Retry errors, Tasks and Delete. The tasks show cost, seconds and the result.
  - New task type: analyse crashes (prompt article_analyst) without persons, without a place, or all. The result is compared with the crash (persons, distance to the place) and saved with the task. With the option to fill, persons are added to crashes without persons and a place (exact to 3 km) to crashes without a place. Stored data is never changed; what is added is saved in the task result.
  - Worker: Stop worker button, skips paused batches, tries a task again after a temporary error (busy, rate limit, time-out), saves cost, tokens and seconds per task. An AI request stops after 3 minutes.
  - New table ai_batches and new columns in ai_tasks: run install/add_ai_batches.sql once before uploading this version. The old tasks get one batch per questionnaire and day. Also in install/createdatabase.sql.
  - New file general/AiCrashAnalysis.php. The import uses its conversion of the AI answer too.

18 december 2026 v915:
- New table answers_log: every answer to a question, by a person or an AI, also when it is overwritten later in answers. With who answered (user or AI model), the explanation, the source (form, ai, import or initial) and the time. answers keeps one answer per article and question and works as before.
  - install/add_table_answers_log.sql: on existing websites run it once before uploading this version. It copies the current answers into the log as source initial. Also in install/createdatabase.sql.
  - The explanation that a person types after the answer is added to their last answer in the log.
  - install/import_lexisnexis_scores.php also adds its answers to the log.

17 december 2026 v914:
- Research, year overview: the key figures show who scored the articles ("Scored by"): the number of articles per AI model, or human, from the answer to question 1. Also in the CSV.

17 december 2026 v913:
- install/import_lexisnexis_scores.php: imports the scores of the UvA paper about 2024 (q1–q3 of analysis_corpus_2024.csv) as answers to questions 10, 11 and 12, as AI answers of "openai/gpt-5.1 (UvA paper 2024)". Existing answers are not overwritten. Done on the live database.

17 december 2026 v912:
- Research, year overview: new part 9 "Scores for online and print", like figure 9 of the UvA paper, with the words per headline. Print: articles from a newspaper archive without a link whose outlet name is not a website (like "De Stentor"). With a CSV download.
- Research, year overview: the header of the outlet list no longer shows the rows through it. More space between the killed and injured collision matrix.

17 december 2026 v911:
- Research, year overview: new part 3 "Crash locations", a map with a dot for each crash (red: people killed), like figure 3 of the UvA paper. Click a dot to open the crash. With a CSV download. The parts after it moved up one number.

17 december 2026 v910:
- Menu: the year overview is now called "Year overview" (it did not fit). The text key research_uva_2026 is now year_overview.
  - install/rename_translation_research_uva_2026.sql: on existing websites run step 1, upload this version, then run step 2 (both done on the live database).
- Research, year overview: the page scrolls at the edge of the window, not next to the text. The collision matrix only scrolls sideways.

17 december 2026 v909:
- Research, year overview: loads at once when you change a filter. The Load data button is gone. A custom period loads when both dates are filled in.
- Menu: "Research UVA 2026" is now "Media humanization · year overview" (key research_uva_2026, all languages; done on the live database). install/init_data.sql has the new texts.

17 december 2026 v908:
- Research: the page research_uva_2026 is now a year overview of a public media humanization questionnaire, in the order of the UvA paper about 2024: key figures, articles per outlet, people per transportation mode, collision matrix, scores, and scores per crash month, outlet and crash type (motorized vs non-motorized, killed or not). Crash date, the country of the questionnaire, no unilateral crashes. A CSV download for each part. Visible to everyone.
- Questionnaire results: a question that is in more than one questionnaire no longer counts twice. A questionnaire that is not public can only be loaded by administrators (the check never worked).

15 december 2026 v907:
- AI prompt builder: a prompt with an output format of more than 5000 characters can be saved again. The column ai_prompts.response_format is a TEXT column (65,535 bytes); the check now counts bytes against that limit.

5 december 2026 v906:
- Statistics: the tooltip of the bars (transportation modes, top lists) now points at the middle of the colored bar, not at the mouse (v905).

5 december 2026 v905:
- Statistics: the tooltip of the bars (transportation modes, top lists) follows the mouse sideways, instead of always being in the middle of the bar.

5 december 2026 v904:
- install/init_data.sql: new copy of the live database, after the old key accident_date_info was removed (step 2 of install/rename_translation_accident_date_info.sql, done on the live database).

5 december 2026 v903:
- Texts: the key accident_date_info is now crash_date_info (tooltip of the crash date). Two unused names are removed from the text lists (deadly_crashpartners, Sort_questions).
  - install/rename_translation_accident_date_info.sql: on existing websites run step 1, upload this version, then run step 2 (step 1 done on the live database).
- install/init_data.sql is a fresh copy of the live database (new article_analyst prompt, current texts).

5 december 2026 v902:
- Texts: the website says crash, not accident. In French (17 texts) and Spanish (8 texts) the texts with accident now say crash (plural crashs) and choque, like the key crash in that language. German keeps Unfall.
  - install/update_translation_no_accident.sql has the new texts. On existing websites run it once (done on the live database).

5 december 2026 v901:
- AI prompt builder: the list of prompts uses the standard popup list (choiceList), like the other lists.

5 december 2026 v900:
- AI prompt article_analyst (add window), changed in the live database; there is no code change:
  - The AI listed one person per vehicle and ignored the totals of the article (1 dead and 7 injured in three cars gave 3 people). The description of humans now says: list exactly as many humans as the article counts.
  - The AI took the word scooter literally and chose the kick scooter. The description of transportation_mode now explains it: in a Dutch article scooter is a motorScooter, in an English (American) or German article a scooter or Roller is a stand-up scooter, also an electric or motorized one (Lime).
  - In the live database 144 persons in 134 Dutch crashes were changed from kick scooter (16) to motor scooter (3), because the article only said scooter.
  - install/init_data.sql still has the old prompt: on a new website copy the prompt from the live database.

5 december 2026 v899:
- Statistics - General: the tooltips of the bars use the plural after a number (1,194 doden, morts, muertos), with the new texts stats_dead and stats_injured. The button 1 Year is An in French.
- The tooltip of the one-sided crash icon showed One_sided_crash**: the code asked for a key that does not exist. The error No article ID found has a translation (No_article_id_found).
- 66 translations that the code does not use any more are removed from the live database (install/remove_unused_translations.sql).
  - install/add_translation_statistics_general.sql and install/add_translation_no_article_id.sql have the new texts. On existing websites run the last part of the first and the whole second file once (added to the live database).

5 december 2026 v898:
- Statistics - General: the range buttons say 2 Years, 5 Years and 10 Years (plural). New text stats_years; in Dutch it stays Jaar (2 jaar).
  - install/add_translation_statistics_general.sql has the new text. On existing websites run the last part of it once (added to the live database).

5 december 2026 v897:
- Statistics - General: the tooltip of a bar in the crashes graph points at the top of the highest bar of that year or month, and not at the top of the whole column.
- Texts: 10 translations of the statistics page (Spanish, French and German) had garbage characters instead of accents (A├▒o instead of Año), because the SQL file was once run in a Windows console. They are fixed in the live database. install/add_translation_statistics_general.sql has a warning how to run it.

5 december 2026 v896:
- Statistics - General, the crashes graph: choose the range with the buttons Auto, 1 Year, 2 Year, 5 Year, 10 Year and All. The graph shows months for 1 and 2 years and years for the rest, so the Year and Month buttons are gone. Auto skips the nearly empty years at the start of the data.
- The bars of the statistics page have the same tooltips as the rest of the website.
  - install/add_translation_statistics_general.sql has the new texts (all, stats_auto). On existing websites run the last part of it once (added to the live database).

4 december 2026 v895:
- Popups are light again, as before: white, with the black buttons of the website. They keep the new structure (rounded corners, header left, standard footer, the lists of cards) and the colours are the variables --popup-* in main.css, so another look is a change of those variables.
- A full screen popup (Add an AI model) looks like the crash window: the red gradient with a white header bar with the back arrow, and light cards. Its buttons are yellow and dark grey. The prompt list on the dark page of the prompt builder stays dark.

4 december 2026 v894:
- Popup Add new crash: the tab you point at (Article or Crash) had a light grey background with white text, so the text could not be read. The hover colour is a light transparent white now.

4 december 2026 v893:
- Popups: a floating popup is flat dark grey again, without the red gradient. A full screen popup (formFullScreen) keeps the red gradient. The variable --popup-bgimage in main.css can switch it on again.

4 december 2026 v892:
- Popups: the red gradient of the pages in the corner, fading to dark grey. It is the variable --popup-bgimage in main.css.

4 december 2026 v891:
- Popups: the background is neutral dark grey (#1b1b1b) instead of brown. The text and the faint text are neutral too.

4 december 2026 v890:
- All popups have one new look: dark and rounded, with a yellow main button and dark grey other buttons. The colours are the variables --popup-* in main.css. This covers the windows of the crash, article, people, login, questionnaires and AI tasks, and the AI prompt builder. The confirm window stays yellow (a warning), with black buttons. The icons in the window to choose humans have a light tile.
- New standard parts in main.css: formNarrow and formFullScreen (full screen with the red gradient and a back arrow), popupTools, popupSearch, chipToggle and the cards of choiceList (choiceCard).
- The styles of the AI prompt builder page are in their own file research/research.css (they were in main.css). Rules that were overridden or not used are removed.

4 december 2026 v889:
- AI prompt builder, window Add an AI model: a back arrow at the top left (like the crash window) instead of the cross. Click the arrow or the title, or press Escape, to go back.

4 december 2026 v888:
- AI prompt builder, window Add an AI model: it is full screen, without margin, border and rounded corners, and has the red gradient of the pages. Three columns from 1600px wide.

4 december 2026 v887:
- AI prompt builder, window Add an AI model: it is almost full screen, with two columns on a wide screen. Above the list are a search box, the switches Structured outputs (on at the start) and Free, and a choice to sort (newest, cheapest, name). The number of models is shown.
  - A model is one compact block: name and price on one line, and below it the date and structured outputs. Models without a fixed price (routers) say Variable. Models that are added already are at the end.
  - Keys: arrow keys choose a model, Enter adds it and Escape closes the window.

4 december 2026 v886:
- AI prompt builder: the prompt list shows the model name without the name of the company again. In the window Add an AI model the name of the company is shown in a subtle fainter colour.

4 december 2026 v885:
- AI prompt builder: in the prompt list the name of the company in front of the model (Google:) is back, in a subtle fainter colour.

4 december 2026 v884:
- AI prompt builder: the prompt list shows the model name without the name of the company (Gemini 3.5 Flash Lite, not Google: Gemini 3.5 Flash Lite).

4 december 2026 v883:
- AI prompt builder: the lists in the windows Add an AI model and Where should the website use this prompt have the same look as the prompt list: transparent dark blocks, yellow for the choice.

4 december 2026 v882:
- AI prompt builder: the blocks of the prompt list are a bit transparent, so they are lighter than black.

4 december 2026 v881:
- AI prompt builder: the prompt list has a new look. Black blocks, the chosen prompt is yellow, and the prompts that the website uses have a small red LIVE label.

4 december 2026 v880:
- AI prompt builder: the windows (Add an AI model, About this model, Where should the website use this prompt) are dark dialogs that fit the page, not white. The icons in the buttons are bigger.

4 december 2026 v879:
- AI prompt builder: the buttons are solid like the buttons of the main window: yellow for the main action (Save, Run test), dark grey for the others and light pink for Delete. They are all 30px high.

4 december 2026 v878:
- AI prompt builder: all buttons have the same corner radius (3px) as the buttons of the rest of the website.

4 december 2026 v877:
- AI prompt builder: the window to add a model is a new dialog. The models are cards (price, structured outputs, date) that you can search. The card you choose opens its description. Models that are added already are grey and say Added. The Add model button works when you have chosen a model.

4 december 2026 v876:
- AI prompt builder, tab Live use: the text has the normal size, without the Live badge and without the sentence that the status bar above already says.

4 december 2026 v875:
- AI prompt builder: next to the model list are three icon buttons: info, add a model and more. The line with the prices is removed: the info popup has the prices, the context size, structured outputs, the date and the description of the model.

4 december 2026 v874:
- AI prompt builder: the description of the model is behind a button About next to the model list. It opens in a popup, with a link to openrouter.ai.

4 december 2026 v873:
- AI prompt builder: the texts use a middle dot (·) instead of | between the parts (model prices, prompt id and owner, model list, test summary).

4 december 2026 v872:
- AI prompt builder: About this model is a link at the end of the line with the prices. It shows the description of the model under that line.

4 december 2026 v871:
- AI prompt builder: About this model has the same small text as the line with the prices above it, and takes less space.

4 december 2026 v870:
- AI prompt builder: the instruction of the test is above the options.

4 december 2026 v869:
- AI prompt builder: the Amount field of the test has the same height and text size as the list next to it.

4 december 2026 v868:
- AI prompt builder: the number of test articles is called Amount (was Count).

4 december 2026 v867:
- AI prompt builder: the number of test articles is called Count (was Number).

4 december 2026 v866:
- AI prompt builder, tab Output format: Instructions is a button like Compact.

4 december 2026 v865:
- AI prompt builder, tab Output format: the heading that repeated the tab name is removed. One row has the status (Valid JSON, number of characters) on the left and the buttons Compact and Instructions on the right.

4 december 2026 v864:
- AI prompt builder: the menu behind the model list is the same popup menu as the language menu (it closes when you click somewhere else). The own menu of the page is removed.

4 december 2026 v863:
- AI prompt builder: the button next to the model list is Add model. Remove this model and Update all models are in a small menu behind it.

4 december 2026 v862:
- AI prompt builder: the Delete button is greyed out for a prompt that the website uses and for a new prompt that is not saved yet. The tooltip says why.

4 december 2026 v861:
- AI prompt builder: a yellow dot at the title shows that the prompt has changes that are not saved. Choosing another prompt, New or closing the page asks first. Ctrl+S saves.
- The page opens faster: the Openrouter credits are loaded after the page is shown (aiInit does not return credits any more). The prompt that was open last time opens again.
- The Save button of a prompt that the website uses says Save to live. The model list no longer shows the date and SO. On a narrow screen the list is shorter and the editor scrolls into view.

4 december 2026 v860:
- AI prompt builder: the id of a prompt is no longer shown in the list. It is still in the line above the editor.

4 december 2026 v859:
- AI prompt builder: the New button has the same style and height as the search box next to it.

4 december 2026 v858:
- AI prompt builder: new buttons. Save is white, Save copy and the others have an outline, Delete is red and Run test is yellow.

4 december 2026 v857:
- AI prompt builder: the Models menu closes when you click somewhere else, click one of its buttons or press Escape.

4 december 2026 v856:
- AI prompt builder: the prompts in the list are cards with a border. A green stripe on the left marks the prompts that the website uses.

4 december 2026 v855:
- AI prompt builder: new layout. The list shows the prompts that the website uses first (with the name of their place), then the other prompts, with a search box. The editor has tabs (Prompt, Output format, Live use), a status bar that says if the prompt is live, and the model buttons are behind Models. The test is under the editor.
- A prompt now has a name (ai_prompts.title). Without a name it shows the name of its place on the website, or Untitled. Save copy adds (copy).
  - On existing websites run install/add_column_ai_prompts_title.sql once, before uploading this version.

4 december 2026 v854:
- The town of a crash (crashes.city) is removed again: nothing uses it now that the top 10 cities is gone, and a better geocoder can bring it back later (git tag city-v853 has the code of v853). The page, the import API and install/backfill_locations.php do not save it any more, the AI prompts article_analyst and article_location do not ask for it, and install/backfill_cities.php, add_column_crashes_city.sql, update_ai_prompt_city.sql and the PDOK and HERE reverse geocoders are removed.
  - A website that ran those scripts: the column crashes.city is not used any more and can stay, or be dropped with ALTER TABLE crashes DROP COLUMN city. The property city in the two prompts is removed with an UPDATE (see this entry in git).
  - ai_prompts.response_format stays a text column.

4 december 2026 v853:
- Statistics - General: the top 10 cities is removed.
- The town of a crash (crashes.city) now comes from the AI, in the same answer as the place (the prompts article_analyst and article_location have a new property city), and not from a geocoder. It is saved when a crash is added with the AI, by the import API (the caller may also send city) and by install/backfill_locations.php. A crash that is edited by hand keeps its town while its place stays the same; a changed place without a town from the AI has none. The page sends the town with the crash and forgets it when somebody places the pin.
  - install/update_ai_prompt_city.sql adds the property to the two prompts and makes ai_prompts.response_format a text column (the format of article_analyst was 4,907 of 5,000 characters). On existing websites run it once, together with install/add_column_crashes_city.sql, before uploading this version.
  - lookupCity() is removed. pdokReverseCity() and hereReverseCity() stay for install/backfill_cities.php, which is not used for now.

4 december 2026 v852:
- The town of a crash (crashes.city): PDOK adds the province behind a name that exists more than once ("Beers NB", "Bergen (NH)"). That is removed, so the town is "Beers" and "Bergen". It is 15 of the 2,400 places of the Netherlands.

4 december 2026 v851:
- The town of a crash (crashes.city) is now saved with the crash: when a crash is added, when its place is changed, by the import API and by install/backfill_locations.php. A crash without a new place keeps its town. Without a town (a failed request) the crash is saved anyway, and install/backfill_cities.php fills it later.
  - lookupCity() in general/utils.php: PDOK in the Netherlands (only a place within 2 km, PDOK always answers with the nearest place), HERE for the rest. The geocoder for the coordinates of the AI (geocodeAiLocation) is unchanged.
  - Needs the column crashes.city: run install/add_column_crashes_city.sql before uploading.

4 december 2026 v850:
- install/backfill_cities.php: crashes in the Netherlands are looked up with PDOK (free, no key), the others and the places PDOK does not know with HERE. This saves about 17,000 of the 30,000 free HERE requests per month. PDOK's 's-Gravenhage is saved as Den Haag.

4 december 2026 v849:
- Statistics - General: the top 10 cities uses the new column crashes.city, so it counts all crashes with coordinates and not only those with a place description.
  - install/add_column_crashes_city.sql adds the column. On existing websites run it BEFORE uploading this version, and run install/add_translation_statistics_general.sql again.
  - install/backfill_cities.php fills the column with the HERE reverse geocoder (dry run by default, --apply to save, --limit=N). One request per crash; the free plan has 30,000 per month.

4 december 2026 v848:
- Statistics - General: the content is at most 800 pixels wide, so the graphs are not huge on a big screen.

4 december 2026 v847:
- Statistics - General: the page scrolls at the edge of the window, not in a box in the middle.

4 december 2026 v846:
- Statistics - General: top 10 countries, cities and media (articles), with the same filters.
  - There is no city column: the city is taken from the place description ("street, city, country"). Only crashes with such a description are counted (about 30%), the page says how many.
  - install/add_translation_statistics_general.sql has the new texts. On existing websites run it again.

4 december 2026 v845:
- Statistics - General: a new page. Cards (crashes, articles, dead, injured, children dead, articles per crash), a graph of crashes and dead per year or month, and dead and injured per transportation mode. The graphs are plain SVG and follow the filters.
  - install/add_translation_statistics_general.sql adds the new texts. On existing websites run it once.

3 december 2026 v844:
- Import API: the message of a review status now lists the candidate crashes with their score and the crash found by the AI (date and place), so a moderator can judge it without searching.

1 december 2026 v843:
- Answer with AI: the model inception/mercury-2 is no longer available on OpenRouter. The prompt questionnaire_answerer now uses google/gemini-3-flash-preview, and Mercury 2 is removed from the model list (install/init_data.sql). On existing websites, change the model in the AI prompts window or run an UPDATE on ai_prompts.

5 november 2026 v842:
- Lexis Nexis import: only the article is taken from the csv (title, text, outlet, publication date). The AI of the site reads the crash, and the students' crash date and place are a hint: if the AI finds a date more than a day away or a place more than 3 km away, the status is review and nothing is saved.
  - install/lexisnexis_csv_to_jsonl.py joins events with near-identical articles, and gives events that look wrong (articles far apart, other number of dead) or that may be the same as another event an eventflag. Articles of such events are not grouped: each is checked on its own.
  - install/import_lexisnexis_csv.php has --max-ai=N.
- Import API: the new optional field hint (date, latitude, longitude) to check the AI. It is described on the export page.

5 november 2026 v841:
- Add AI model window: the description of the selected model is shown directly below it, over the full width of the table, so it is always in view. It has a link to the model page on openrouter.ai, because OpenRouter itself shortens the descriptions.

5 november 2026 v840:
- Crash window: the whole white header is the back button (hand cursor and a light hover color).
- In the list, a click on the photo of an article opens the crash instead of the external article. The media name still links to the article. In the crash window the photo still links to the article.

4 november 2026 v839:
- New design for the crash window:
  - It is dark like the rest of the site and starts under the top bar, so the menu button, the country list and the other menus stay visible.
  - A white header with a back arrow, as wide as the crash card. The page scrolls at the side of the screen.
  - A crash page that is loaded directly (a shared link or a reload) shows the same window, with the country list in the top bar. The back arrow goes back to the previous page, or to the home page.
  - Switching from one crash to another does not add a step to the browser history.
- The menus (navigation, country, profile and language) have dark colors.
- The white cards and the yellow research notice have rounded corners.

4 november 2026 v838:
- The bookmark (/quickadd/) has a bookmark sign 🔖 in front of its name, so it stands out in the bookmarks bar (a bookmark cannot have its own icon). The sign is in the button text, so the icon in the button is gone. Run install/add_translation_bookmarklet.sql again (the new name in de, en, es, fr and nl). A bookmark that was already installed keeps its old name: rename it or drag the button again.

4 november 2026 v837:
- Add article: the AI could take the wrong day when an article says "on Wednesday" (a week too early). The article date in the AI prompts now includes the weekday, for example `2026-11-04 (Wednesday)`.

3 november 2026 v836:
- The bookmark page moved from /bookmarklet/ to /quickadd/ (a neutral name, so it can also be used for a browser extension later). The link in the add crash window, the messages when fetching fails and the bookmark itself use the new address. Bookmarks that were installed from /bookmarklet/ no longer work: drag the button from /quickadd/ again. The folder bookmarklet/ is no longer needed on the server: delete it.

3 november 2026 v835:
- The bookmark page (/bookmarklet/) is easier to find and to understand:
  - The add crash window has a link under the article url to the bookmark page.
  - The page has the titles Install once and Use, and a text about how to show the bookmarks bar (Ctrl+Shift+B, Cmd+Shift+B on a Mac).
  - Two infographics (no text, so they work in every language): dragging the bookmark to the bookmarks bar, and using it on an article. The button has the bookmark icon.
  - On a website that has the bookmark texts: run install/add_translation_bookmarklet.sql once (the new texts in de, en, es, fr and nl, and the texts Bookmarklet_install and Bookmarklet_use without the "Install once:" and "Use:" at the start).

3 november 2026 v834:
- Clean up with AI: a title that starts with a curly quote (‘ or “) or has a dash in front of it could get a broken character, because the separators were removed byte by byte. Now they are removed as characters.

3 november 2026 v833:
- The AI prompt for Clean up with AI now keeps paragraphs with facts about the crash, also when they start with a label like "UPDATE:". On a website that has the prompt: run install/update_ai_prompt_article_text_cleaner.sql again.

3 november 2026 v832:
- Add article, Clean up with AI: the title is cleaned too. The AI removes the website name or slogan (`... | Sleutelstad`), a label like `112 ZWOLLE :`, a marker like `[video]` and a second headline in the title. It only removes parts: the new title must be a part of the old one (this is checked), otherwise the old title stays. The title is also cleaned when the text is too short for cleaning.
  - The step 2 text now says "Cleaning up the title and text with AI...".
  - New tag [article_sitename] for AI prompts.
  - On a website that has the prompt of v831: run install/update_ai_prompt_article_text_cleaner.sql (keeps the model) and install/add_translation_clean_up_with_ai.sql again (the step 2 texts). add_ai_prompt_article_text_cleaner.sql and init_data.sql have the new prompt for new websites.

3 november 2026 v831:
- Add article: the text is cleaned with AI by itself after the article is fetched (also with the bookmark), and there is a new button Clean up with AI under the full text. The AI looks at the paragraphs of the text and says which ones are not part of the article: bylines, dates, photo captions, links to other articles, slider and embed texts, and other articles on the same page. It only removes paragraphs, it never writes text. The rules of the cleaner run first. Limited with RateLimit (moderators are exempt).
  - While the AI cleans, the spinner is shown over the full text. When fetching an article, the window with the found tags stays until the text is cleaned up and shows "Step 2: Cleaning up the text with AI...". New text Cleaning_up_text.
  - New class ArticleTextAICleaner, ajax function cleanArticleTextWithAI, prompt function article_text_cleaner (also in AiPromptFunctions and init_data.sql).
  - On an existing website: run install/add_ai_prompt_article_text_cleaner.sql (the prompt, does nothing if it exists) and install/add_translation_clean_up_with_ai.sql (the new texts in de, en, es, fr and nl) once.

3 november 2026 v830:
- Similar crashes (crash form, merge window): the match rating is now shown as squares instead of stars.

1 november 2026 v829:
- Add article with the bookmark: if the article link already exists, only the message with a link to the crash is shown. The add window is no longer opened.

1 november 2026 v828:
- Add article with the bookmark: if the article link already exists, this is now shown right away (with a link to the crash) instead of when saving. The link in the error message when saving no longer ends with a stray }.

1 november 2026 v827:
- Merge window and similar crashes in the crash form: a crash with more than one article shows the number of articles (2 articles) instead of +1, and the stars are no longer followed by a dot.

1 november 2026 v826:
- Similar crashes (crash form, merge window, import API): the title is no longer compared, because a later article is often about the trial and not about the crash. The score is now 0 to 5 points (exact place 2, place nearby 1, same day 2, one day apart 1, same transportation modes 1, no mode in common -2) and is shown as a match rating of 1 to 5 stars. From 3 stars the crash is shown. A crash without a place is not found. The import API attaches an article automatically from 5 stars (was 5 points before, with the title counting), from 3 stars the status is review.
- Crash form: possible duplicates are shown as compact rows (like the merge window, with thumbnail, stars, date, distance and persons), at most 3. For a new crash the button Compare in detail opens the merge window on top of the form, with the article at the top, the likely crashes and a search. Add article to this crash adds the article, No match, back to the form closes the window and the form stays filled in.
- New texts (add on the live website with Admin > Translations): Similar_compare_in_detail, Merge_this_article, Merge_article_header, Merge_article_explanation, Merge_pick_crash, Merge_select_crash_article, Merge_no_match_back.

28 october 2026 v825:
- research/HtmlResearch.php: line endings changed.

28 october 2026 v824:
- Admin pages: inputs and selects above a table are off-white like the editable cells, buttons have a light frame so they show on the black side, the checkbox of the API token form uses the checkbox images (a bit larger, also on the Export page). The Questionnaires setup page has the red gradient, and tabs on the red pages have an underline instead of a grey block.

28 october 2026 v823:
- Admin pages (Humans, API tokens, Translations, Long texts) have the red gradient of the main page. Tables on these pages have a transparent header and tinted rows (admin red, moderator yellow). The select and buttons above a table are one row (.adminToolbar). The editable cells of the translations are off-white with black text and a black frame when you type.

28 october 2026 v822:
- Admin page API tokens: same layout as the other admin pages, the table no longer needs a horizontal scrollbar.

28 october 2026 v821:
- Import API: imported crashes and articles do not go to the top of the stream (Recent, Last changed). The stream time is the publication time of the article, and an article added to an existing crash leaves the crash where it is. Crashes entered by hand still go to the top.
- README: why HERE is used and a note about its free plan. TODO.md is ignored by git.

28 october 2026 v820:
- New admin page API tokens (Admin menu, /admin/api_tokens): admins make, revoke and delete the tokens of the import API. The owner of a token must be a moderator or an admin, and a token stops working when its owner is no longer one. The token is shown once; only a hash is saved. The command line script workers/create_api_token.php checks the owner too.

28 october 2026 v819:
- New import API for articles from other sources: POST /api/import (api/import.php, general/ImportService.php, described on the export page). It checks if the article is known (same source and id, same url, or same title on about the same day), reads the crash data with the AI or takes it from the request, adds the article to a crash that fits (SimilarCrashes) or makes a new crash. Crashes that may be the same get status review. Imported crashes and articles wait for moderation. Articles may have no url.
- Tokens: `php workers/create_api_token.php --user=ID --name="Name"` (also --autoapprove, --max-ai). Only a hash is saved. Every import is saved in the table import_articles.
- Crashes and articles have an origin (user, api or ai) and originname. The crash and article show API and the source as the one who added it. Articles without url show the site name without a link.
- install/lexisnexis_csv_to_jsonl.py and install/import_lexisnexis_csv.php: import of the Lexis Nexis csv of the students (4979 articles, 3387 crash events).
  Add to the database before you upload this version (also in install/createdatabase.sql):
  `ALTER TABLE crashes ADD COLUMN origin varchar(10) NOT NULL DEFAULT 'user' COMMENT 'who entered it: user, api or ai' AFTER locationaccuracy, ADD COLUMN originname varchar(50) NULL COMMENT 'for api: the source, for example lexisnexis' AFTER origin;`
  `ALTER TABLE articles ADD COLUMN origin varchar(10) NOT NULL DEFAULT 'user' COMMENT 'who entered it: user, api or ai' AFTER ai_questionnaire_status, ADD COLUMN originname varchar(50) NULL COMMENT 'for api: the source, for example lexisnexis' AFTER origin;`
  and the tables api_tokens and import_articles (create table statements at the end of install/createdatabase.sql).

28 october 2026 v818:
- Cleaning of article texts: rules for 1twente.nl (photo credit News United, Google preferred source advert, tip line, closing line). A line like "Vandaag 18:17" is removed for all websites.

28 october 2026 v817:
- Export page: the option to include the full text of the articles uses the checkbox images of the menus (white on the dark page) instead of the browser checkbox (.exportOption in main.css).

28 october 2026 v816:
- Export page: moderators get a checkbox Include the full text of the articles (alltext), off by default. Without it they get the public file. The server checks that the user is a moderator (ajaxExport option includeAllText).

28 october 2026 v815:
- The public export (and /api/crashes.json.gz) no longer has the full text of the articles (alltext): the licence of some sources does not allow publishing it. Moderators get a download with alltext. The cache folder is public, so that file has a name that cannot be guessed (made with the database password). The download name stays roaddanger_data_all_text_date.json.gz.
- Export page: the field description of alltext is a row of its own.

28 october 2026 v814:
- Export page, data specification: a description of all fields of crashes, persons and articles (type, null values, date format), a shortened JSON example with a Copy button, and a table of the country codes (loaded from the countries of the website).
- The tables of codes (transportation mode, health, countryid) are next to each other. The rows of answered_by_type were outside the table body.
- The headings h2 and h3 on the export page are easier to tell apart from the text (styles under #export in main.css).

28 october 2026 v813:
- Stable url for automatic downloads of the crash data: https://roaddanger.org/api/crashes.json.gz (new api/crashes.php, rewrite rule in .htaccess). It sends the daily export, makes it when it is older than 24 hours, and supports If-Modified-Since and ETag (answer 304 if unchanged). No session or cookie. Do not use the /cache/ urls for this: they can change.
- The export code moved from admin/ExportHandler.php to general/ExportFiles.php, used by the export page and the api.
- Export page: a new part Automatic download with the url, notes, a curl and a Python example. Code blocks have a fixed width font and a Copy button (copyCodeBlock in js/utils.js, .codeBlock styles in main.css).

27 october 2026 v812:
- Add crash popup, duplicate check: each crash that may be the same has a button Add article to this crash. Only the article is added, the data of that crash does not change (saveArticleCrash option articleOnly, also works for helpers). Then you go to that crash.
- The duplicate check shows why a crash looks the same, one line each: same place (with the distance) or place nearby, same day, the same words in the title, same transportation modes. The link opens in a new tab.
- The questions "Replace crash data?" and the new one use the confirm window of the site, not the one of the browser.
  New texts in the table languages: add_article_to_this_crash, add_article_to_found_crash_question, similar_reason_exact_place, similar_reason_near_place, similar_reason_same_day, similar_reason_title_words, similar_reason_same_modes.

27 october 2026 v811:
- Add and edit crash popups: the blue focus border of a field was cut off on the left side. The scrolling area now has a little room around the fields.

26 october 2026 v810:
- The map does not show crashes with a place that is less accurate than 3000 metres (crashes.locationaccuracy, constant MAP_MAX_ACCURACY_METERS in general/utils.php). A pin in the middle of a town would look like an exact place. The crash stays in the lists and on its own page. Crashes without a known accuracy stay on the map.

26 october 2026 v809:
- Duplicate check when you add a crash: after the AI has read the article, a yellow box shows crashes that may be the same (new file general/SimilarCrashes.php, ajax function findSimilarCrashes).
  - Only crashes of the day before, the same day or the day after, in the same country. A crash that is too far away for the accuracy of both places is never the same. Two exact places count heavily, two towns hardly. Common words in the title, the same kinds of vehicles and the same day also count; people in other vehicles count against.
- Merge crashes window made clearer:
  - The crash at the top is deleted and its articles move to the crash that you keep. Both have a title for each article, a place and the people. A swap button changes which one is kept.
  - The list shows the crashes that look the same, most likely first. Typing a text searches 60 days around the crash. The date margin select is gone.
  - Each crash in the list shows the distance and the difference in days. The selected crash has a green frame. The Merge button is off until a crash is selected.
  - Merge without a selected crash showed an error and then went on anyway. The crash list of the page was not updated after a merge.
  New texts in the table languages: similar_crashes_found, merge_crashes_explanation, merge_remove_crash, merge_keep_crash, merge_select_crash, merge_likely_same, merge_swap, merge_no_similar, merge_same_day, merge_days_later, merge_days_earlier.

26 october 2026 v808:
- Edit crash, crash tab: a new button Read data from article. The AI reads the article again and fills date, humans, characteristics and place, as when you add a crash. It asks first if the data may be replaced. Nothing is saved until you click Save.
  New text read_data_from_article in the table languages.

26 october 2026 v807:
- Edit crash, map: a new button Remove location removes the pin. Clicking the marker no longer asks "Delete location?". Before, this question also appeared after moving the marker.
  New text remove_location in the table languages. Change edit_location_instructions too: it still says "Click marker to delete a location".

26 october 2026 v806:
- New column crashes.locationaccuracy: the estimated accuracy of the place in metres, NULL if unknown. Add the column to the database before you upload this version:
  `ALTER TABLE crashes ADD COLUMN locationaccuracy int unsigned NULL COMMENT 'estimated accuracy of the place in metres. NULL: unknown' AFTER locationdescription;`
  If the database refuses because of old dates 0000-00-00, run `SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION';` first. The column is also in install/createdatabase.sql.
  - Add and edit crash save it, and the crash data loads it. The AI answer fills it from the geocoder (50 m for an intersection, up to a few kilometres for a road or a town). A person who places or moves the pin on the map sets it to 25 m. Deleting the pin empties it.
- Better coordinates from the AI answer: new function geocodeAiLocation in general/utils.php, also used by the add crash window.
  - HERE stays the first choice, as it is the only one that finds intersections. A result that is far from the coordinates of the AI is not used.
  - For the Netherlands, PDOK (the Dutch government geocoder, free) is asked when HERE finds nothing, or only the town for a text with a street. PDOK finds small paths, roads and junction pieces that HERE does not know. New function pdokGeocode.
- New script install/backfill_locations.php adds the place to crashes that have none. The AI reads the article (new prompt function article_location, made with --create-prompt or in the AI prompt builder) and the geocoder finds the coordinates.
  - Dry run by default, --validate to compare with crashes that have a place, --apply to add the places, --revert to remove them. Every crash seen is in the table crashes_location_backfill. Several parts can run at the same time (--part=2/4).
  - Only places that are exact to 3000 metres are added (--max-accuracy). The accuracy is saved in crashes.locationaccuracy if the column exists.
- OpenRouterAIClient does not load config_secret.php again if a script loaded a config already. The place article_location is in general/AiPromptFunctions.php.

26 october 2026 v805:
- New AI prompt builder page (research/ai_prompt_builder):
  - Three columns: the list of prompts, the editor and the test. The list replaces the Load window. A prompt that the website uses has a label with the name of its place.
  - Test a prompt on the latest articles, random recent articles or one article. Three run at the same time, with a Stop button. Every article gets a card with the people per vehicle, the place, the time, the cost and the tokens, and the raw response and the article text to open. At the top: the median time and the cost in total and per 1000.
  - The output format has a check for valid JSON and shows the number of characters of the 5000 that the database holds. A Compact button makes the JSON shorter.
  - Saving checks the output format. Save, Save copy and Delete keep working. Save copy makes a prompt that the website does not use.
  - OpenRouterAIClient::chatWithMeta also returns the cost (usage.cost) and the time of the request. New ajax functions aiFindTestArticles and aiGetCredits.
- "Use on live website" instead of the select System function:
  - New general/AiPromptFunctions.php lists the places on the website where an AI prompt is used, with a name and a description: article_analyst, questionnaire_answerer, article_reframe_UVA, article_reframe and translator (planned).
  - A prompt that the website does not use has a button Use on live website. It opens a window with the places and the prompt that each place uses now. The new prompt replaces the old one in one step (ajax function aiUseOnLive). The old prompt stays in the list without a place.
  - Saving a prompt does not change its function any more. A prompt that the website uses cannot be deleted. A prompt that the website uses cannot get another place.
- The page /reframe_text/ asks for the prompt article_reframe. Before it looked for article_reframe_text, that does not exist, so the page gave an error. A missing prompt gives a clear message.

26 october 2026 v804:
- AI prompt builder: saving a prompt without a function (also Save copy) failed with "Duplicate entry '' for key web_function" when another prompt already had an empty function. An empty function is now saved as NULL, as the column is unique. A prompt without a function is shown as [none].

26 october 2026 v803:
- AI prompt builder:
  - The Save button did nothing for a prompt that was loaded from the list and has no function. Now it is saved.
  - Save copy makes a new prompt without the function of the original, as a function can only belong to one prompt. Before, it asked if you wanted to overwrite and then failed on the unique function.

26 october 2026 v802:
- Better coordinates in the add crash window. The geocoder (HERE) in geocodeLocation (general/utils.php):
  - Only accepts a result in the country that the AI gives (in=countryCode). Before, a street or village with the same name in another country could be returned. New file general/iso_country_codes.php converts the two letter country code to the three letter code of HERE.
  - When nothing is found, the optional text geocoder_fallback of the AI (town and country) and less detailed versions of the text are tried, at most 4 requests. Every version keeps a town and a country, as a road number alone is found anywhere.
  - Returns the result type (houseNumber, intersection, street, locality, ...), a rough accuracy in metres (accuracyMeters) and simplified (true for a less detailed text). A request has a time limit of 10 seconds.
  - extractDataFromArticle does not use a result that is far from the coordinates of the AI (more than 50 km, or 25 km for a less detailed text). The coordinates of the AI are used then.

22 october 2026 v801:
- New robots.txt: search engines and other crawlers that follow the rules may only fetch the home page and the about page, with the files these pages need.
- The page /aboutthissite/ is now /about/ (there is no redirect from the old url). The links in the cookie banner, the menu and the long texts (child_victims_info, counter_party_info, website_info) are changed, also in install/init_data.sql.

22 october 2026 v800:
- The headless browser, used to fetch articles, now gets a temporary profile folder (--user-data-dir) that is removed after each run. Before, every run left a profile with cache of several MB in the home folder of the server, which filled the disk.
  - New function removeFolder in general/meta_parser_utils.php. buildHeadlessBrowserCommand has a second parameter, the profile folder.

20 october 2026 v799:
- Article text cleaning:
  - The rules for the DPG Media websites are shared by ad.nl, bd.nl, bndestem.nl, destentor.nl, ed.nl, gelderlander.nl, pzc.nl, parool.nl, trouw.nl and volkskrant.nl: "Maak ons je Google-favoriet", "Interessant voor jou", "Blijf op de hoogte" and the name of the editorial team ("Redactie", "112Redactie"). Destentor keeps its own section names.
  - A date and time on a line of its own is also removed with a comma directly after the year ("20 oktober 2026, 09:49"), with a dash or with a space.

20 october 2026 v798:
- Article text cleaning:
  - Removed: a line with place, date and time of publication on its own ("Groningen 19 oktober 16:08") and the navigation of a blog ("Bericht navigatie", "Berichtnavigatie", "Post navigation").
  - A first paragraph that starts with place, date and time ("Groningen 19 oktober 16:08 Maandagmiddag ...") is also recognised as a repeat of the text that follows. This happens when the description of a page is put in front of the article text.

20 october 2026 v797:
- New page /bookmarklet/ with a bookmark for websites that block the server (Cloudflare check). The user drags it to the bookmarks bar once and clicks it on the article page. The page is sent from the browser of the user to the website, the server reads it like a downloaded page and the add crash window opens with the article filled in. Nothing is saved on the server.
  - Text that the user selected on the page is used as the full text.
  - Without text in the page tags, the add window finds the article in the page with Readability (new library scripts/Readability.js, Apache 2.0, version 0.6.0). The text is cleaned by the server, so the user sees what will be saved.
  - The same for the fetch button: if the page has no article text in its tags, the server also returns the page and the window looks for the article in it.
  - The message when fetching is blocked or finds no data has a link to the bookmark page.
- New ajax function cleanArticleText: cleans a text like an article text, without saving.
- Article text cleaning: a short line that starts with © is a photo credit and is removed.
- parseMetaDataFromHtml and addCleanedAllText in general/meta_parser_utils.php are shared by the fetch button and the bookmark.
- New texts: bookmarklet_title, bookmarklet_intro, bookmarklet_install, bookmarklet_use, bookmarklet_select, bookmarklet_link_text.

19 october 2026 v796:
- The window to add or edit a crash has two tabs: Article and Crash.
- A new crash starts at the Article tab with one button, "Continue to crash data". It checks date, title and full text, opens the Crash tab and extracts the crash data from the article with AI.
  - The Crash tab shows a spinner and a wait text while the AI works, then the fields with a notice to check the data.
  - Going back and forth does not extract again. If the article changed, it asks before the crash data is replaced. A failed extraction is not repeated, so data filled in by hand is kept.
  - The button "Extract data with AI" is gone.
- Editing a crash from the crash menu opens the Crash tab, editing an article opens the Article tab. Adding an article to an existing crash does not extract data.
- The map on the Crash tab has the right size when the tab opens. The tab is tidier: groups with a line between them, country and address on one row, a lower map.
- New texts: continue_to_crash_data, extracting_crash_data, replace_crash_data_question. Changed: ai_extract_info. No longer used: extract_data_from_text, add_article_date, add_full_article_text.

16 october 2026 v795:
- The summary of an article is always made from its full text when the article is saved: the first paragraph, or more if it is short, up to about 300 characters, cut at the end of a sentence.
  A heading in front is skipped. Before, a summary that was filled was not changed when editing.
- New script install/regenerate_summaries.php makes the summaries of the articles that are already in the database in the same way. Dry run by default, the old summaries are saved in a backup table and can be restored.
  Articles without a full text keep their summary.

16 october 2026 v794:
- Article text cleaning: lines with the name, date and time of publication are removed ("Carin Beenen 11-02-19, 08:52 Laatste update: 12:40"). They were in 7% of the articles.
- install/clean_article_texts.php:
  - Option --port=3307 for an SSH tunnel next to a local MySQL, and a clear message if the connection fails.
  - The report no longer counts a removed hidden character (soft hyphen, zero-width space) as a removed line.

16 october 2026 v793:
- install/clean_article_texts.php: option --config=path to use the config file of another website, and the dry run asks the database for a read-only session.

16 october 2026 v792:
- The full text of an article is cleaned when it is fetched and when it is saved (new class ArticleTextCleaner, rules in general/article_text_rules.php):
  - Tidy paragraphs: one blank line between paragraphs, no trailing or double spaces, no hidden characters.
  - Removed: tip requests and WhatsApp lines, newsletter and liveblog adverts, links to other articles, bylines, photo credits, dates and comment counts on a line of their own.
  - The first paragraph is removed if the text repeats it, also with a place name in front ("Veenendaal - ..."). Subheadings of the article are kept.
- New script install/clean_article_texts.php cleans the articles that are already in the database. Dry run by default, the old texts are saved in a backup table and can be restored.
- Saving an article cuts the full text at 10,000 characters, not bytes. A multibyte character could be cut in half.

16 october 2026 v791:
- install/init_data.sql: the languages (de, en, es, fr, nl) are a copy of the live table again.
  New: the texts for the full text hint and error, from_date and up_to_date in all languages, and the French corrections.
  The English texts added_crashes and added_articles, removed on the live site, are gone.

16 october 2026 v790:
- Moderators can see that crashes or articles wait for moderation:
  - A dot on the profile button in the top bar.
  - A count next to Moderations in the profile menu and in the main menu.
  - The count updates when a crash or article is approved.

16 october 2026 v789:
- Export data: the crashes export loads all persons and articles with one query each, instead of two queries for every crash.
  With 21,000 crashes this takes 1.2 seconds instead of 4 on a local database. The exported data is identical.

16 october 2026 v788:
- Export data: only one request at a time creates an export file. It takes a lot of memory and time, and the page can be called by anyone.
  - Other requests get the existing file, even if it is older than 24 hours. Without a file they get the message to try again in a minute.
  - After an attempt, also a failed one, a new export is not created for 10 minutes.
  - The crashes download now shows error messages, like the research download already did.
- The downloaded export file has the date the export was made in its name, for example roaddanger_data_all_text_2026-10-16.json.gz.

16 october 2026 v787:
- Export data fixes:
  - The exports no longer contain crashes and articles that are still waiting for moderation, and no answers about them.
  - The publication date of an article is now in ISO 8601, like the crash date. It was in the database format, and each crash had an empty publishedtime field.
  - Removed unused variables.
- The cache cleanup ran at almost every save instead of once per hour (a test value of 6 seconds was left in).

16 october 2026 v786:
- Export data: the generated export files (crashes and research data, renewed after 24 hours) are now stored in the cache folder instead of the admin folder.
  The cache folder is cleaned automatically and is not in git. The old files in the admin folder can be deleted.

16 october 2026 v785:
- Top bar: the initials circle is a bit bigger (26 pixels), so it is as high as the Add button.

16 october 2026 v784:
- Top bar, small screens:
  - The title now stays in the middle of the screen. The buttons on the right can no longer push it aside.
  - The language button moves to the navigation menu on screens narrower than 400 pixels.
- Top bar, logged in: round badge with the initials of the first name (Jan Derk gives JD) instead of the person icon.
  The first name is shown next to it when there is room, with the full name as tooltip.
  If fewer than a few characters fit, only the initials are shown.

16 october 2026 v783:
- Search icon in the top bar on all pages with filters. It opens the filters with the cursor in the search field.
  The filter button scrolls out of view, the top bar does not. A dot on the icon shows that filters are active.
- Small screens: the top bar has room for the extra icon (the title no longer gets pushed off the screen).

16 october 2026 v782:
- The summary field is removed from the add and edit crash window. It was confusing next to the full text.
  The summary shown in the lists and used in search is now made by the server from the start of the full text (max 300 characters, cut at the end of a sentence).
  An existing summary is not overwritten.
- Fetch article: the description is only put in front of the full text if the article text does not already start with it. About 1 in 6 texts had the first paragraph twice.

15 october 2026 v781:
- The full text of an article is now required when saving a crash, in the form and on the server. Research needs it.
  The hint next to the field says to copy the text from the article if it is not filled automatically.
  New text for the error and the hint in all languages (nl, en, de, es, fr).

11 october 2026 v780:
- The bus icon has a higher roof and a raked windscreen. It looked like a box.

11 october 2026 v779:
- New transportation mode icons, all in one style: straight lines and hard corners.
  The old cars looked too friendly for a website about crashes. The car has a higher bonnet and a sharp nose, the taxi a roof sign,
  the truck is clearly bigger than the van. The bus, tram, train, tractor, pedestrian, bicycle, scooters, wheelchair and moped car follow the same style.
- The one-sided crash icon, its filter button and the unknown icon are redrawn in the same style. The one-sided icon no longer depends on a font.

11 october 2026 v778:
- AGENTS.md: security rules (escaping, inline event handlers, credentials in the request body, rate limits).

11 october 2026 v777:
- Security: tooltips are shown as plain text. No tooltip uses HTML, so allowHTML is removed from all tippy calls.
  Text that ends up in a tooltip can no longer be run as HTML.

11 october 2026 v776:
- Security: final check for cross-site scripting (XSS). All places that show text from users are escaped now.
  - The title of an article was shown unescaped in the "delete article" question. A moderator could be attacked with a crafted title.
  - Also escaped: the reason of a blocked website, prompt and model names and question texts on the research pages, tooltips of questions, and the email address in the password reset email.
  - No other problems found in the pages, the url parameters and the reframe tools.

11 october 2026 v775:
- Account page redesigned: a profile card and a separate change password card. It also shows a log in button when you are not logged in.
- Security: changing your email address or password needs your current password.
  - The current password field for the email address only appears when you change the email address.
  - Wrong guesses count as failed logins, so these fields cannot be used to guess the password.
  - Changing the password has its own server function (changePassword). The profile function no longer accepts a password.
  - New texts profile, change_password, current_password and current_password_info, in English, German, Spanish, French and Dutch. Add them to the languages table before uploading. They are in install/init_data.sql for new websites.

11 october 2026 v774:
- Security: fetching a web page for the add article form is limited for visitors who are not moderators.
  - 60 free requests per hour per network, and 1000 per day for everybody. After that the block starts at 1 minute and doubles.
  - No database change: the table rate_limit_events from v766 is used.

11 october 2026 v773:
- Security: the login no longer shows whether an email address is registered.
  - The server does not send emailexists anymore. The login form shows "Password incorrect" for an unknown email address and for a wrong password.
  - A login with an unknown email address takes as long as one with a wrong password.

11 october 2026 v772:
- Security: changing your password on the profile page now ends the "stay logged in" logins on all other devices. The login of this browser stays.

11 october 2026 v771:
- Fixed: saving the profile with an invalid password (too short, or different from the confirmation) still saved the name, email and language.
  Everything is now checked first and saved in one go.
- The profile also checks that the email address is not used by another user and that the language exists.

11 october 2026 v770:
- Security: the AI functions are protected against abuse and costs.
  - Answering questionnaires with AI is now for moderators only. It saved answers in the database for anyone.
  - AI requests from other visitors (extract article data, both reframe tools) are limited per network and in total per day.
    After the free requests the block starts at 1 minute and doubles, as with login attempts. Moderators are not limited.
  - No database change: the table rate_limit_events from v766 is used.

10 october 2026 v769:
- Security: a visitor can no longer switch on development mode with a fake Host header.
  Development mode (error messages on screen, background scripts startable from the browser) now also requires that the request comes from the computer itself.
- Security: an initialization error no longer shows file names and the stack trace to visitors. It is written to the error log.
- The sender name of emails uses the trusted host name.

10 october 2026 v768:
- Security: a visitor gets a new session id when logging in (with a password or with the remember me cookie).
  A session id that someone else planted before the login can no longer be used afterwards.

10 october 2026 v767:
- Security: the server now sends security headers with every page and ajax response.
  - Other websites cannot show this website in a frame. Browsers do not guess file types. Fewer details go to other websites in the referrer.
  - Browsers keep using https for this website after a visit.

10 october 2026 v766:
- Security: limits on login attempts, registrations and password reset requests.
  - After a few free tries, the visitor is blocked. The block starts at 1 minute and doubles with every next try, up to 1 hour.
  - Applies to failed logins (per account and network, per network, per account), registrations and password reset requests.
  - The error message says how long to wait.
  - New table rate_limit_events (see install/createdatabase.sql). Create it on the server before uploading. Without the table nothing is limited.

10 october 2026 v765:
- Fixed: the AI prompt functions did not work on MySQL 8.4: the column function is now quoted in the SQL.
  This affects the AI prompts page, saving prompts, and the AI article analysis and answering.
- AGENTS.md: SQL rule about the function column.

10 october 2026 v764:
- Fixed: calling an unknown function, or a function without permission, on the research ajax page gave a PHP fatal error. It now gives a clear error message.

10 october 2026 v763:
- Security: the ajax pages only accept POST requests with a JSON body from this website. Links and forms on other websites can no longer trigger actions.

10 october 2026 v762:
- Security: login and password reset now only accept data in the request body, not in the url.

10 october 2026 v761:
- All error messages from the server and the pages are now in English (registration, profile, password reset, moderation, delete user, blocked domain message).
- The password reset page title is now in English.

10 october 2026 v760:
- Security: password reset and "stay logged in" are handled more carefully.
- Security: login and password reset data are no longer sent in the url.
- Database change. Run this before uploading this version:
  - ALTER TABLE users MODIFY passwordhash varchar(255) NULL, MODIFY passwordrecoveryid varchar(64) NULL;
  - ALTER TABLE logins MODIFY tokenhash varchar(255) NULL;
- The password reset email is now in English.
- config_secret.example.php: new optional TRUSTED_HOSTS setting for other hosts, like a test server.

10 october 2026 v759:
- Security: text, names and links from users are now shown more carefully on several pages.
- Security: links entered by users must be http or https links.
- Security: the password reset page handles its url parameters more carefully.

10 october 2026 v758:
- Security: the login check is stricter.
- Security: downloading article webpages is stricter: urls are checked, redirects are checked, timeouts and a certificate check are added.

10 october 2026 v757:
- Admin - Humans on a phone: each user is now a small card with all information, made with CSS from the same table cells.
  This replaces the hidden columns of v756.

10 october 2026 v756:
- Admin - Humans: easier to use on a phone. Id, last active, permission and registered are hidden on small screens.
  The permission and last active time are shown below the name instead. The table no longer scrolls sideways.

10 october 2026 v755:
- README: optional installation step to try the website with PHP's built-in web server.

10 october 2026 v754:
- Friendly urls: the .htaccess files now use FallbackResource instead of mod_rewrite.
- The http to https redirect is removed from the .htaccess files. Set it in the server configuration.
- README: requirements updated.

10 october 2026 v753:
- cache folder added to .gitignore.

10 october 2026 v752:
- New AGENTS.md with instructions for AI coding agents.
- Private folder test renamed to scratch (not in git).

9 october 2026 v751:
- Installation: install/init_database.php now ends with a message that you can open the website and log in.

9 october 2026 v750:
- Fixed: Admin - Humans: the menu of a user was cut off when the table was short, so Delete could not be reached.
  The menu now opens on top of the page.

9 october 2026 v749:
- Installation:
  - New install/seed_test_data.php adds made-up test data (400 crashes with articles and people) to a new website.
    This is an optional step in the README.

9 october 2026 v748:
- Installation:
  - New install/init_database.php creates the database and tables and adds the initial data from install/init_data.sql:
    languages, countries, long texts, AI models and AI prompts.
  - New install/create_admin_user.php creates an administrator. init_database.php asks for the first administrator.
  - README rewritten: requirements and installation instructions are up to date.
- MySQL 8 is now supported besides MariaDB:
  - database.php: new function isMariaDB(). Query time limit and sql_mode are set for the database type.
- Fixed: install/createdatabase.sql could not be loaded on a fresh database:
  - Foreign keys referenced a non-existing table "c" instead of crashes.
  - Tables are now created in dependency order (crashes before articles and crashpersons).
  - Column "function" in ai_prompts is now quoted.
  - articles.publishedtime default is now current_timestamp() instead of '0000-00-00 00:00:00'.

9 october 2026 v747:
- Fixed: admin/createdatabase.sql could not be loaded on a fresh database:
  - Foreign keys referenced a non-existing table "c" instead of crashes.
  - Tables are now created in dependency order (crashes before articles and crashpersons).
  - Column "function" in ai_prompts is now quoted.
  - Added a note about the relaxed sql_mode needed for the '0000-00-00' default in articles.

9 october 2026 v746:
- Code: Config template moved from a comment in config.php to config_secret.example.php.
- Code: A clear error message is shown when config_secret.php is missing.

9 october 2026 v745:
- Code: admin/createdatabase.sql updated to match the current database structure.

30 september 2026 v744:
- Filter close buttons now have a round background when hovering over them.

26 september 2026 v743:
- Statistics General:
  - Health and persons filter options added
- Filter:
  - Added year options (2026, 2025, etc).
  - Fixed: "Last x years" filter in research did not return exactly 2 years, it included the complete first year.
  - Code: SQL improved to use indices for filtering on a year.

26 september 2026 v742:
- Fixed: Webpage layout where navigation or filter sections were sometimes visible
- Fixed: French plural for crashes fixed from "crash" to "crashs"

26 september 2026 v741:
- General Statistics page now has a filter option
- Custom date filter now shows the Start en End dates on the filter status bar
- Fixed: Dead_(multiple) translation error in Dutch
- Added CHANGELOG.md file

2 August 2026 v739:
- Chromium: no-sandbox option again added as it is required on new server.

29 July 2026 v738:
- Chromium: --no-sandbox option removed as we run on a new server
- Improved documentation for installation

15 May 2026 v737:
- Questionnaire results:
- Bars now show number of crashes for each segment score.

7 May 2026 v736:
- Answer questionnaire questions form can now be closed by clicking on the background.