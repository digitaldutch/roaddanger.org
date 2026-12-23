<?php

class HtmlResearch {

  public static function questionnaireSettings(): string {
    global $database;

    $texts = translateArray(['Questionnaires', 'Admin', 'Id', 'New', 'Edit', 'Delete', 'Save', 'Cancel']);

    // Add countries
    $countryOptions = '';
    foreach ($database->countries as $country) {
      $countryOptions .= "<option value='" . htmlspecialchars($country['id'], ENT_QUOTES) . "'>" . htmlspecialchars($country['name'], ENT_QUOTES) . "</option>";
    }

    // Year overview: only public Bechdel questionnaires
    $yearOverview = $database->getYearOverviewSettings();
    $yearOverviewOptions = '';
    foreach ($database->getQuestionnaires(true) as $questionnaire) {
      if ($questionnaire['type'] !== 1) continue;
      $selected = $questionnaire['id'] === $yearOverview['questionnaireId']? ' selected' : '';
      $yearOverviewOptions .= "<option value='{$questionnaire['id']}'$selected>" . htmlspecialchars("{$questionnaire['title']} (id {$questionnaire['id']})") . "</option>";
    }

    return <<<HTML
<div id="pageMain">
<div id="main" class="pageInner pageInnerWide">

  <div class="pageSubTitle">Questionnaires | Setup</div>

  <div class="tabBar" onclick="tabBarClick();">
    <div id="tab_questionnaires" class="tabSelected">Questionnaires</div>
    <div id="tab_questions">Questions</div>
    <div id="tab_yearOverview">Year overview</div>
  </div>

  <div class="tabContent" id="tabContent_questionnaires">

    <div class="adminToolbar">
      <button class="button" onclick="newQuestionnaire();" data-inline-admin>{$texts['New']}</button>
      <button class="button" onclick="editQuestionnaire();" data-inline-admin>{$texts['Edit']}</button>
      <button class="button buttonRed" onclick="deleteQuestionnaire();" data-inline-admin>{$texts['Delete']}</button>
    </div>
  
    <table id="table_questionnaires" class="dataTable headNotSticky" style="min-width: 500px;">
      <thead>
        <tr><th>Id</th><th>Title</th><th>Type</th><th>Country ID</th><th>Questions active</th><th>Results public</th><th>Exclude unilateral</th></tr>
      </thead>
      <tbody id="tableBodyQuestionnaires" onclick="tableDataClick(event, 1);" ondblclick="editQuestionnaire();">    
     </tbody>
    </table>  
    
    <div id="spinnerLoad"><img alt="Spinner" src="/images/spinner.svg"></div>
  </div>

  <div class="tabContent" id="tabContent_questions" style="display: none;">
    <div class="adminToolbar">
      <button class="button" onclick="newQuestion();" data-inline-admin>{$texts['New']}</button>
      <button class="button" onclick="editQuestion();" data-inline-admin>{$texts['Edit']}</button>
      <button class="button buttonRed" onclick="deleteQuestion();" data-inline-admin>{$texts['Delete']}</button>
    </div>
    <div class="smallFont" style="margin: 0 0 5px 5px;">Sort questions with drag and drop.</div>
  
    <table id="table_questions" class="dataTable headNotSticky" style="min-width: 500px;">
      <thead>
        <tr><th>Id</th><th>Question</th><th>AI prompt / explanation <span style="font-weight: normal;">(For AI. Be explicit and test!)</span></th></tr>
      </thead>
      <tbody id="tableBodyQuestions" onclick="tableDataClick(event);" ondblclick="editQuestion();">    
     </tbody>
    </table>  
    
    <div id="spinnerLoad"><img alt="Spinner" src="/images/spinner.svg"></div>
  </div>

  <div class="tabContent" id="tabContent_yearOverview" style="display: none;">
    <form class="yearOverviewSettings" onsubmit="saveYearOverviewSettings(); return false;">
      <p>What every visitor sees on the <a href="/statistics/year_overview">year overview</a>. Visitors choose the year, and the country in the header.</p>

      <label for="yearOverviewQuestionnaire">Questionnaire (Bechdel, with public results)</label>
      <select id="yearOverviewQuestionnaire" class="popupInput">$yearOverviewOptions</select>

      <label for="yearOverviewMinArticles">Scores per outlet: minimum number of articles with a score</label>
      <input id="yearOverviewMinArticles" class="popupInput" type="number" min="1" max="1000" required value="{$yearOverview['minArticles']}">

      <div><input type="submit" class="button" style="margin-left: 0;" value="{$texts['Save']}" data-inline-admin></div>
    </form>
  </div>

</div>
</div>

<div id="formQuestion" class="popupOuter">
  <form class="formFullPage" onclick="event.stopPropagation();" onsubmit="saveQuestion(); return false;">

    <div id="headerQuestion" class="popupHeader"></div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>
    
    <div id="spinnerLogin" class="spinner"></div>
       
    <input id="questionId" type="hidden">

    <label for="questionText">Question text</label>
    <input id="questionText" class="popupInput" type="text" maxlength="200">
       
    <label for="questionExplanation">Explanation/prompt for AI. Be explicit and test or AI fails. Max 1000 characters</span></label>
    <textarea id="questionExplanation" maxlength="1000" style="height: 75px; resize: vertical;" class="popupInput" autocomplete="off"></textarea>
       
    <div class="popupFooter">
      <input type="submit" class="button" style="margin-left: 0;" value="{$texts['Save']}">
      <input type="button" class="button buttonGray" value="{$texts['Cancel']}" onclick="closePopupForm();">
    </div>
    
  </form>
</div>

<div id="formQuestionnaire" class="popupOuter">
  <form class="formFullPage" onclick="event.stopPropagation();" onsubmit="saveQuestionnaire(); return false;">

    <div id="headerQuestionnaire" class="popupHeader"></div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>
    
    <div id="spinnerLogin" class="spinner"></div>
       
    <input id="questionnaireId" type="hidden">

    <label for="questionnaireTitle">Title</label>
    <input id="questionnaireTitle" class="popupInput" type="text" maxlength="100">
       
    <label for="questionnaireType">Type</label>
    <select id="questionnaireType">
      <option value="0">Question list</option>
      <option value="1">Bechdel</option>
    </select>    
       
    <label for="questionnaireCountryId">Country</label>
    <select id="questionnaireCountryId">$countryOptions</select>    

    <label><input id="questionnaireActive" type="checkbox">Active</label>
    
    <label><input id="questionnairePublic" type="checkbox">Public results</label>

    <label><input id="questionnaireExcludeUnilateral" type="checkbox">Exclude unilateral crashes</label>

    <div class="formSubHeader">Questions</div> 
    
    <div>
      <div class="menuButton bgAdd" onclick="addQuestionToQuestionnaire();"></div>
      <div class="menuButton bgRemove" onclick="removeQuestionFromQuestionnaire();"></div>
    </div>

    <div class="smallFont" style="margin: 0 0 5px 5px;">Sort questions with drag and drop.</div>

    <table class="dataTable">
      <thead><th>Id</th><th>Question</th></thead>
      <tbody id="tbodyQuestionnaireQuestions" onclick="tableDataClick(event, 2);"></tbody>
    </table>

    <div id="questionnaireSpinner" class="spinner"></div>
    <div id="questionnaireNoneFound" style="display: none;">No questions found</div>

    <div class="popupFooter">
      <input type="submit" class="button" style="margin-left: 0;" value="{$texts['Save']}">
      <input type="button" class="button buttonGray" value="{$texts['Cancel']}" onclick="closePopupForm();">
    </div>
    
  </form>
</div>

<div id="formAddQuestion" class="popupOuter">
  <form class="formFullPage" onclick="event.stopPropagation();" onsubmit="selectQuestionToQuestionnaire(); return false;">

    <div id="headerQuestion" class="popupHeader">Add question to questionnaire</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>
    
    <div id="addQuestionQuestions"></div>
       
    <div class="popupFooter">
      <input type="submit" class="button" style="margin-left: 0;" value="Add">
      <input type="button" class="button buttonGray" value="Cancel" onclick="closePopupForm();">
    </div>
    
  </form>
</div>
HTML;
  }

  public static function QuestionnaireAnswer(): string {
    $texts = translateArray(['Questionnaires', 'Questionnaire_answers', 'Injury', 'Dead_(adjective)', 'Child', 'Exclude_unilateral',
      'Show_results']);

    $htmlSearchPersons = HtmlBuilder::getSearchPersonsHtml(widthPixels: 140);

    $htmlIntro = <<<HTML
  <p>On this page questionnaires can be answered with AI or by humans. One can also easily check
  how the AI has answered questions by sorting and filtering on it. Use it to tweak question explanation or prompt instructions.
  Test thoroughly to prevent AI slop from entering the results.</p>
  
  <p>You can queue articles for processing and then start the AI answerer to process the queue.
  <ul>
  <li>Queue a few articles</li>
  <li>Start the AI answerer</li>
  <li>When done sort on "Answered at" to see the last processed articles</li>
  <li>Double-click an article to see the results and correct them manually if wrong</li>
  <li>Tweak the question prompt or AI system prompt until AI answers all questions correctly</li>
</ul>
  </p>
HTML;

    $htmlIntro = HtmlBuilder::getCollapsableIntroHTML($htmlIntro, true);


    return <<<HTML
<div id="pageMain">
  <div class="pageSubTitle">{$texts['Questionnaire_answers']}</div>

  <div class="pageInner">
    $htmlIntro
  </div>

  <div id="filterBar" class="filterBar filterBarTransparent" style="display: flex; align-items: flex-end;">

    <div class="toolbarItem">
      <span id="filterResearchDead" class="menuButtonBlack bgDeadWhite" data-tippy-content="{$texts['Injury']}: {$texts['Dead_(adjective)']}" onclick="clickAnswerQuestionnairesFilterButton();"></span>      
    </div>

    <div class="toolbarItem">
      <span id="filterResearchChild" class="menuButtonBlack bgChildWhite" data-tippy-content="{$texts['Child']}" onclick="clickAnswerQuestionnairesFilterButton();"></span>      
    </div>

    <div class="toolbarItem">
      <span id="filterResearchNoUnilateral" class="menuButtonBlack bgNoUnilateralWhite" data-tippy-content="{$texts['Exclude_unilateral']}" onclick="clickAnswerQuestionnairesFilterButton();"></span>      
    </div>
  
    <div class="toolbarItem">
      $htmlSearchPersons
    </div>

    <div class="toolbarItem">
      <label>Answered by
      <select id="filterAnsweredByType" class="filterBarInput active">
        <option value=""></option>
        <option value="unanswered">Unanswered</option>
        <option value="ai">Answered by AI</option>
        <option value="human">Answered by a human</option>
      </select></label>
    </div>
    
    <div class="toolbarItem">
      <label>Sort
        <select id="filterSort" class="filterBarInput active">
        <option value="published" selected>Published</option>
        <option value="added_at">Added at</option>
        <option value="answered_at">Answered at</option>
      </select></label>
    </div>
    
    <div class="toolbarItem">
      <div class="button buttonMobileSmall buttonImportant" onclick="selectFilterAnswerQuestionnaires(event)">{$texts['Show_results']}</div>
    </div>
    
  </div>
     
  <div id="tableWrapper" style="display: none; width: 100%; padding: 0;">
    
    <table class="dataTable headNotSticky">
      <thead>
        <tr>
          <th>Article ID</th>
          <th>Published</th>
          <th>Article title</th>
          <th>Answered at</th>
          <th>Answered by</th>
          <th>Humans</th>
        </tr>
      </thead>
      <tbody id="dataTableArticles" ondblclick="answerQuestionnairesDblClick()"></tbody>
    </table>
    
  </div>

  <div id="spinnerLoad"><img src="/images/spinner.svg" alt="spinner"></div>

HTML;
  }

  public static function questionnaireResults(): string {
    global $database;
    global $user;

    $texts = translateArray(['Filter', 'Questionnaires', 'Export_data', 'results', 'Injury', 'Dead_(adjective)', 'Child',
      'Exclude_unilateral', 'Always', 'Custom_period', 'Crash_date']);

    $publicOnly = ! $user->admin;
    $questionnaires = $database->getQuestionnaires($publicOnly);

    $questionnairesOptions = '';
    foreach ($questionnaires as $questionnaire) {
      $extraInfoParts = [];
      if ($user->admin && $questionnaire['public'] === 1) $extraInfoParts[] = 'public';
      if ($user->admin && $questionnaire['active'] === 1) $extraInfoParts[] = 'active';
      $extraInfo = !empty($extraInfoParts) ? ' (' . implode(', ', $extraInfoParts) . ')' : '';

      $questionnairesOptions .= "<option value='" . (int)$questionnaire['id'] . "'>" . htmlspecialchars($questionnaire['title'] ?? '', ENT_QUOTES) . "$extraInfo</option>";
    }

    $htmlSearchPersons = HtmlBuilder::getSearchPersonsHtml(widthPixels: 140);
    $htmlSearchCountry = HtmlBuilder::getSearchLocationHtml('filterResearchCountry', 'UN');

    $lastYears = array_reverse(getLastYears(10));
    $optionsYears = '';
    foreach ($lastYears as $year) $optionsYears .= "<option value='{$year}'>{$year}</option>";

    return <<<HTML
<div id="pageMain">
<div class="pageInner">
  <div class="pageSubTitle">{$texts['Questionnaires']} | {$texts['results']}</div>
  
  <div>Questionnaire settings</div>
  <div id="filterBar" class="filterBar filterBarTransparent" style="display: flex;">
    <div class="toolbarItem"><select id="filterQuestionnaire" class="filterBarInput active" oninput="questionnaireResultsFilterChange()">$questionnairesOptions</select></div>
    
    <div class="toolbarItem" data-bechdel-option="true">
      <select id="filterResearchGroup" class="filterBarInput active" onchange="questionnaireResultsFilterChange();">
        <option value="" selected>No groups</option>
        <option value="year">Group by year</option>
        <option value="month">Group by month</option>
        <option value="source">Group by source</option>
        <option value="country">Group by country</option>
      </select>
    </div>
  
    <div class="toolbarItem" data-bechdel-option="true">
      <select id="filterMinArticles" class="filterBarInput active" onchange="questionnaireResultsFilterChange();" data-tippy-content="Minimum amount of articles for a group to be visible">
        <option value="0">[No minimum]</option>
        <option value="1">Min. 1 article</option>
        <option value="2">Min. 2 articles</option>
        <option value="3" selected>Min. 3 articles</option>
        <option value="5">Min. 5 articles</option>
        <option value="10">Min. 10 articles</option>
      </select>
    </div>
  </div>
  
  <div>Article filters</div>
  <div id="filterBar" class="filterBar filterBarTransparent" style="display: flex;">

    <div class="toolbarItem">
      <span id="filterResearchDead" class="menuButtonBlack bgDeadWhite" data-tippy-content="{$texts['Injury']}: {$texts['Dead_(adjective)']}" onclick="clickQuestionnaireResultsOption();"></span>      
    </div>

    <div class="toolbarItem">
      <span id="filterResearchChild" class="menuButtonBlack bgChildWhite" data-tippy-content="{$texts['Child']}" onclick="clickQuestionnaireResultsOption();"></span>      
    </div>

    <div class="toolbarItem">
      <span id="filterResearchNoUnilateral" class="menuButtonBlack bgNoUnilateralWhite" data-tippy-content="{$texts['Exclude_unilateral']}" onclick="clickQuestionnaireResultsOption();"></span>      
    </div>
    
    <div class="toolbarItem">
      $htmlSearchCountry
    </div>
    
    <div class="toolbarItem">
      <select id="filterResearchPeriod" class="filterBarInput active" data-tippy-content="{$texts['Crash_date']}" oninput="questionnaireResultsFilterChange();">
        <option value="">{$texts['Always']}</option>
        $optionsYears
        <option value="1_year">Last 12 months</option>
        <option value="2_year">Last 2 years</option>
        <option value="3_year">Last 3 years</option>
        <option value="5_year">Last 5 years</option>
        <option value="10_year">Last 10 years</option>
        <option value="custom">{$texts['Custom_period']}</option>        
      </select>
    </div>
    
    <div id="groupPeriodCustom" style="display: none;">
      <div class="toolbarItem">
        <input id="searchDateFrom" class="filterItem active" type="date" data-tippy-content="Start date" oninput="questionnaireResultsFilterChange();">
      </div>
  
      <div class="toolbarItem">
        <input id="searchDateTo" class="filterItem active" type="date" data-tippy-content="End date" oninput="questionnaireResultsFilterChange();">
      </div>    
    </div>  

    $htmlSearchPersons
    
    <div class="toolbarItem">
      <div class="button buttonMobileSmall buttonImportant" style="margin-left: 5px;" onclick="loadQuestionnaireResults()">Load data</div>
    </div>

  </div>

  <div id="spinnerLoad"><img alt="Spinner" src="/images/spinner.svg"></div>

  <div id="questionnaireResults" style="display: none;">
    <h1 id="questionnaireHeader"></h1>

    <div id="questionnaireInfo"></div>
    
    <button class="button" style="margin: 5px 0;" onclick="exportQuestionnaire();">{$texts['Export_data']} (JSON)</button>
  
    <div id="questionnaireBechdelIntro" style="width: 100%; margin-bottom: 10px; display: none;">
      <p>The article’s score is determined by the number of questions answered with “Yes” in sequence. The score ends at the first “No”.</p>
      <p id="questionnaireBechdelQuestions"></p>
    </div>
       
    <div id="questionnaireBars" onclick="clickQuestionnaireBars()"></div>
    
    <div id="questionnaireWarning"></div>
  
    <div id="headerStatistics" style="display: none; width: 100%; margin-top: 10px; font-weight: bold; text-align: left;">Statistics</div>
    
    <table id="tableStatistics" class="dataTable" onclick="onClickQuestionnaireStatisticsTable();">
      <thead id="tableQStatsHead"></thead>  
      <tbody id="tableQStatsBody" style="cursor: pointer;"></tbody>
    </table>  
  </div>
  
      
</div>
</div>

<div id="formQuestionnaireArticles" class="popupOuter">

  <div class="formFixed" onclick="event.stopPropagation();">
   
    <div id="headerQuestionnaireArticles" class="popupHeader">Result articles</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>
    
    <div id="questionnaireArticles" class="flexColumn" style="overflow: auto;">Loading...</div>
                            
  </div>
  
</div>
HTML;
  }

  public static function pageAIPromptBuilder(): string {

    return <<<HTML
<div id="pageMain">
  <div class="pbPage">
    <div class="pbTitleRow">
      <div class="pageSubTitle" style="margin: 5px 0;">AI prompt builder</div>
      <div id="aiInfo" class="smallFont">&nbsp;</div>
    </div>

    <div id="spinnerLoad"><img alt="Spinner" src="/images/spinner.svg"></div>

    <div id="aiForm" class="pbGrid" style="display: none;">

      <aside class="pbPanel pbLibrary">
        <div class="pbRow pbSearchRow">
          <input type="search" id="aiPromptSearch" class="inputForm" placeholder="Search prompts" oninput="renderAiPromptList();">
          <button class="pbBtn" onclick="aiNewPromptAsk();">New</button>
        </div>
        <div id="aiPromptList" class="choiceList">Loading...</div>
      </aside>

      <div class="pbMain">

        <section class="pbPanel pbEditor" oninput="aiUpdateDirty();">
          <input type="hidden" id="aiPromptId" value="">
          <input type="hidden" id="aiArticleId" value="">

          <div class="pbPanelHeader">
            <input type="text" id="aiTitle" class="pbTitleInput" maxlength="80" placeholder="Name of this prompt">
            <span id="aiDirty" class="pbDirty" title="Unsaved changes" style="display: none;"></span>
            <span class="pbButtons">
              <button class="pbBtn pbBtnPrimary" id="aiSaveButton" onclick="aiSavePrompt();" title="Ctrl+S">Save</button>
              <button class="pbBtn" onclick="aiSaveCopyPrompt();">Save copy</button>
              <button class="pbBtn pbBtnDanger" id="aiDeleteButton" onclick="deleteAiPrompt();">Delete</button>
            </span>
          </div>
          <div id="promptInfo" class="smallFont">New prompt</div>
          <div id="aiLiveStatus" class="pbStatus"></div>

          <div class="pbRow">
            <select id="aiModel" class="inputForm" oninput="aiModelChange();"></select>
            <button class="pbBtn pbBtnIcon" onclick="showAiModelInfo();" title="About this model: prices and description" aria-label="About this model">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" aria-hidden="true"><circle cx="8" cy="8" r="6.5"/><path d="M8 7.2v4"/><circle cx="8" cy="4.8" r="0.4" fill="currentColor"/></svg>
            </button>
            <button class="pbBtn pbBtnIcon" onclick="showAddAiModelForm();" title="Add a model" aria-label="Add a model">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M8 3v10M3 8h10"/></svg>
            </button>
            <span style="position: relative;">
              <button class="pbBtn pbBtnIcon" onclick="aiModelsMenuClick();" title="More model actions">&#8943;</button>
              <div id="menuAiModels" class="buttonPopupMenu" style="right: 0;">
                <div class="navigationSectionHeader">Model</div>
                <div onclick="removeAiModel();">Remove this model</div>
                <div onclick="updateAiModelsInfo();">Update all models</div>
              </div>
            </span>
          </div>

          <div class="pbTabs">
            <button class="pbTab selected" id="aiTabPrompt" onclick="aiShowTab('Prompt');">Prompt</button>
            <button class="pbTab" id="aiTabFormat" onclick="aiShowTab('Format');">Output format <span id="aiFormatDot" class="pbDot"></span></button>
            <button class="pbTab" id="aiTabLive" onclick="aiShowTab('Live');">Live use</button>
          </div>

          <div id="aiPanePrompt">
            <div class="labelDiv">System prompt</div>
            <textarea id="aiSystemPrompt" class="inputForm pbTextarea"></textarea>

            <div class="labelDiv">User prompt</div>
            <div class="smallFont">Insert:
              <button class="buttonTiny" onclick="insertAITag('article_title');">[article_title]</button>
              <button class="buttonTiny" onclick="insertAITag('article_text');">[article_text]</button>
              <button class="buttonTiny" onclick="insertAITag('questionnaires');">[questionnaires]</button>
              <span>(replaced by the title and full text of the article, and the questionnaire questions)</span>
            </div>
            <textarea id="aiPrompt" class="inputForm pbTextarea"></textarea>
          </div>

          <div id="aiPaneFormat" style="display: none;">
            <div id="section_structured_outputs" style="display: none;">
              <div class="pbToolbar">
                <span id="aiFormatStatus" class="smallFont"></span>
                <span class="pbToolbarActions">
                  <button class="pbBtn pbBtnSmall" onclick="aiCompactResponseFormat();" title="Remove the spaces and line breaks">Compact</button>
                  <a class="pbBtn pbBtnSmall" href="https://openrouter.ai/docs/features/structured-outputs" target="openrouter">Instructions</a>
                </span>
              </div>
              <textarea id="aiResponseFormat" class="inputForm pbTextarea pbTextareaTall" oninput="aiCheckResponseFormat();"></textarea>
            </div>
            <div id="aiNoStructuredOutputs" class="smallFont pbEmpty">This model has no structured outputs. It does not use an output format.</div>
          </div>

          <div id="aiPaneLive" style="display: none;">
            <div id="aiLiveBox" class="pbLive"></div>
          </div>
        </section>

        <section class="pbPanel pbTest">
          <div class="pbPanelHeader"><span>Test</span><span id="aiTestSummary" class="smallFont"></span></div>
          <div class="smallFont">Pick the articles to test the prompt on and click Run test.</div>
          <div class="pbRow">
            <select id="aiTestMode" class="inputForm" style="width: auto;" oninput="aiTestModeChange();">
              <option value="latest">Latest articles</option>
              <option value="random">Random recent articles</option>
              <option value="id">One article by ID</option>
            </select>
            <label id="aiTestCountLabel">Amount <input type="number" id="aiTestCount" value="10" min="1" max="50" class="inputSmall" style="width: 50px;"></label>
            <label id="aiTestIdLabel" style="display: none;">ID <input type="text" id="aiTestArticleId" class="inputSmall" style="width: 70px;"></label>
            <button class="pbBtn pbBtnAccent" id="aiRunButton" onclick="aiRunTest();">Run test</button>
            <button class="pbBtn" id="aiStopButton" style="display: none;" onclick="aiStopTest();">Stop</button>
          </div>
          <div id="aiTestResults" class="pbResults"></div>
        </section>

      </div>

    </div>
  </div>
</div>

<div id="formAiModelInfo" class="popupOuter" onclick="closePopupForm();">
  <div class="formFullPage formNarrow" onclick="event.stopPropagation();">

    <div id="aiModelInfoTitle" class="popupHeader"></div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>

    <div id="aiModelInfoBody"></div>

    <div class="popupFooter">
      <button class="button buttonGray" onclick="closePopupForm();">Close</button>
    </div>

  </div>
</div>

<div id="formUseOnLive" class="popupOuter" onclick="closePopupForm();">
  <div class="formFullPage formNarrow" onclick="event.stopPropagation();">

    <div class="popupHeader">Where should the website use this prompt?</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>

    <div id="useOnLivePlaces" class="choiceList"></div>
    <div id="useOnLiveInfo" class="infoBlock" style="display: none; margin: 10px 0 0 0;"></div>

    <div class="popupFooter">
      <button class="button buttonGray" onclick="closePopupForm();">Cancel</button>
      <button class="button" onclick="aiUseOnLive();">Use on live website</button>
    </div>

  </div>
</div>

<div id="formAddAiModel" class="popupOuter" onclick="closePopupForm();">
  <div class="formFixed formFullScreen" onclick="event.stopPropagation();" onkeydown="aiAddModelKey(event);">

    <div class="popupBackHeader" onclick="closePopupForm();" title="Back (Escape)">
      <div class="buttonBack"></div>
      <div>Add an AI model</div>
    </div>

    <div class="popupTools">
      <input id="filterAiModels" class="popupSearch" type="search" placeholder="Search models" autocomplete="off" oninput="renderAiAddModels();">
      <label class="chipToggle" title="Only models that can answer in a fixed JSON format"><input type="checkbox" id="filterAiStructured" checked onchange="renderAiAddModels();"> Structured outputs</label>
      <label class="chipToggle"><input type="checkbox" id="filterAiFree" onchange="renderAiAddModels();"> Free</label>
      <select id="sortAiModels" class="popupSelect" onchange="renderAiAddModels();" title="Sort">
        <option value="new">Newest first</option>
        <option value="price">Cheapest first</option>
        <option value="name">Name</option>
      </select>
    </div>
    <div class="smallFont" style="margin: 0 0 10px 0;"><span id="addAiModelCount"></span> &middot; For help choosing, see the <a href="https://openrouter.ai/rankings" target="openrouter">most popular AI models</a> on openrouter.ai. Arrow keys choose, Enter adds.</div>

    <div id="addAiModelsBody" class="choiceList choiceGrid"></div>
    <div id="spinnerLoadAddModels" style="margin: 5px 0; justify-content: center;"><img alt="Spinner" src="/images/spinner.svg"></div>

    <div class="popupFooter">
      <span id="addAiModelSelected" class="smallFont popupFooterNote"></span>
      <button class="button buttonGray" onclick="closePopupForm();">Cancel</button>
      <button class="button" id="addAiModelButton" onclick="addAiModel();">Add model</button>
    </div>

  </div>
</div>
HTML;
  }

  public static function page_AI_tasks(): string {
    global $database;

    $optionsQuestionnaires = '<option value=""></option>';
    $questionnaires = $database->getQuestionnaires();
    foreach ($questionnaires as $questionnaire) {
      $text = $questionnaire['id'] . ' ' . $questionnaire['title'];

      $extraInfoParts = [];
      if ($questionnaire['public'] === 1) $extraInfoParts[] = 'public';
      if ($questionnaire['active'] === 1) $extraInfoParts[] = 'active';
      if ($questionnaire['exclude_unilateral'] === 1) $extraInfoParts[] = 'exclude_unilateral';
      $text .= !empty($extraInfoParts) ? ' (' . implode(', ', $extraInfoParts) . ')' : '';

      $optionsQuestionnaires .= '<option value="' . $questionnaire['id'] . '">' . htmlspecialchars($text) . '</option>';
    }

    $htmlFilterCountry = HtmlBuilder::getSearchLocationHtml('filterAddTasksCountry', 'UN');
    $htmlFilterPersons = HtmlBuilder::getSearchPersonsHtml(widthPixels: 140);

    return <<<HTML
<div id="pageMain">
<div class="pbPage">

  <div class="pbTitleRow">
    <div class="pageSubTitle">AI tasks</div>
    <div class="pbButtons">
      <button class="pbBtn pbBtnPrimary" onclick="showNewAIBatchForm()">New batch</button>
      <button class="pbBtn" onclick="startAITaskWorker()">Start worker</button>
      <button class="pbBtn" onclick="stopAITaskWorker()">Stop worker</button>
    </div>
  </div>

  <div id="aiWorkerStatus" class="pbStatus">Worker: <span id="ai_questionnaire_worker_status"></span>
    <div id="spinnerTasksStatus" class="spinnerInline"><img src="/images/spinner.svg"></div>
  </div>

  <div class="pbPanel">
    <div class="pbPanelHeader">Batches</div>
    <div class="atTableScroll atBatchScroll">
      <table class="dataTable headNotSticky atTable">
        <thead>
          <tr>
            <th>Batch</th>
            <th>Created</th>
            <th>Task</th>
            <th>Model</th>
            <th>Progress</th>
            <th>Cost</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody id="dataTableBatches"></tbody>
      </table>
    </div>
    <div id="noBatchesFound" style="display: none; margin: 10px;">No batches yet. Click New batch.</div>
  </div>

  <div class="pbPanel" style="margin-top: 12px;">
    <div class="pbPanelHeader">
      <span id="aiTasksTitle">Tasks of all batches</span>
      <div class="pbButtons">
        <select id="filter_AI_status" class="inputSmall" oninput="filterAITasks()">
          <option value="">All statuses</option>
          <option value="1">Pending</option>
          <option value="2">Completed</option>
          <option value="3">Error</option>
        </select>
        <button id="buttonAllBatches" class="pbBtn" style="display: none;" onclick="selectAIBatch(null)">All batches</button>
      </div>
    </div>

    <div id="tableWrapper" class="atTableScroll">
      <table class="dataTable headNotSticky atTable">
        <thead>
          <tr>
            <th>Task</th>
            <th>Batch</th>
            <th>Status</th>
            <th>Processed</th>
            <th>Article or crash</th>
            <th>Cost</th>
            <th>Result</th>
          </tr>
        </thead>
        <tbody id="dataTableTasks" onclick="aiTaskClick()"></tbody>
      </table>
    </div>

    <div id="spinnerLoad"><img src="/images/spinner.svg" alt="spinner"></div>
    <div id="noTasksFound" style="margin: 10px; display: none;">No tasks found</div>
  </div>

</div>
</div>

<div id="formNewAIBatch" class="popupOuter">
  <div class="formFullPage">

    <div class="popupHeader">New AI batch</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>

    <label>What should the AI do?
    <select id="batchTaskType" class="inputForm" oninput="aiBatchFormChanged()">
      <option value="questionnaire">Answer a questionnaire for articles</option>
      <option value="crash_analysis">Analyse crashes: persons and place</option>
    </select></label>

    <div id="batchSectionQuestionnaire">
      <label>Questionnaire
      <select id="tasksQuestionnaire" class="inputForm" oninput="aiBatchFormChanged()">
      $optionsQuestionnaires
      </select></label>
      <label class="atCheck"><input id="batchSkipAnswered" type="checkbox" checked oninput="aiBatchFormChanged()"> Skip articles that have an answer to the first question</label>
    </div>

    <div id="batchSectionCrashes" style="display: none;">
      <label>Crashes
      <select id="batchSelection" class="inputForm" oninput="aiBatchFormChanged()">
        <option value="no_persons">Crashes without persons</option>
        <option value="no_place">Crashes without a place</option>
        <option value="all">All crashes (to compare the AI with the data)</option>
      </select></label>
      <label class="atCheck"><input id="batchSkipAnalysed" type="checkbox" checked oninput="aiBatchFormChanged()"> Skip crashes that were analysed before</label>
      <label class="atCheck"><input id="batchFillCrashes" type="checkbox"> Add the persons to crashes without persons, and the place to crashes without a place</label>
      <div class="atNote">Stored persons and places are never changed. Without this option the result is only saved with the task, to check first. A place is only added if the geocoder is exact to 3 km.</div>
    </div>

    <label>AI model
    <select id="batchModel" class="inputForm" oninput="aiBatchFormChanged()"></select></label>

    <h3>Which articles</h3>
    <div class="filterBar filterBarTransparent" style="display: flex; flex-wrap: wrap; align-items: flex-end;">
      <div class="toolbarItem">
        <label>Country
        $htmlFilterCountry</label>
      </div>
      <div class="toolbarItem">
        <label>Crash date from
        <input id="batchDateFrom" type="date" class="inputForm" oninput="aiBatchFormChanged()"></label>
      </div>
      <div class="toolbarItem">
        <label>to
        <input id="batchDateTo" type="date" class="inputForm" oninput="aiBatchFormChanged()"></label>
      </div>
      <div class="toolbarItem">
        <label>Source contains
        <input id="batchSiteName" type="text" class="inputForm" placeholder="for example ad.nl" oninput="aiBatchFormChanged()"></label>
      </div>
      <label>Humans
      $htmlFilterPersons</label>
    </div>

    <div><button class="button" onclick="countAIBatchItems();" style="margin: 10px 0;">Count</button></div>

    <div id="batchCountInfo" class="atNote"></div>

    <div id="sectionAddTasks" style="display: none;">
      <label>Number to do (newest first)
      <input id="tasksCount" type="number" min="1" max="50000" value="100" class="inputForm" oninput="showAIBatchEstimate()"></label>
      <div id="batchEstimate" class="atNote"></div>
    </div>

    <div id="spinnerFindTasks" class="spinner"></div>

    <div class="popupFooter">
      <button id="buttonAddTasks" class="button" style="margin-left: 0; display: none;" onclick="createAIBatch();">Create batch and start</button>
      <button class="button buttonGray" onclick="closePopupForm();">Cancel</button>
    </div>

  </div>
</div>

HTML;
  }

  // The year of the year overview. It is in the top bar, next to the country, so it stays visible while scrolling.
  public static function getHeaderYearSelect(): string {
    // Default: the last full year
    $lastYears = array_reverse(getLastYears(10));
    $defaultYear = (int)date('Y') - 1;
    $optionsYears = '';
    foreach ($lastYears as $year) {
      $text = $year === (int)date('Y')? "$year (so far)" : $year;
      $optionsYears .= "<div data-year='{$year}' onclick=\"selectUvaYear('{$year}');\">{$text}</div>";
    }

    return <<<HTML
<div class="headerSelect">
  <div id="filterYear" class="buttonHeader" data-value="$defaultYear" onclick="uvaYearClick(event);">
    <div id="filterYearName">$defaultYear</div>
    <div class="inputArrowDownWhite"></div>
  </div>

  <div id="menuYears" class="buttonPopupMenu">
    <div class="navigationSectionHeader">Year</div>
    $optionsYears
  </div>
</div>
HTML;
  }

  public static function pageResearch_UVA_2026(): string {
    return <<<HTML
<div id="pageMain">
<div class="pageInner pageInnerWide">
  <div class="pageSubTitle">Media humanization: year overview</div>

  <div id="spinnerLoad"><img src="/images/spinner.svg" alt="spinner"></div>

  <div id="uvaReport" class="uvaReport"></div>

</div>
</div>
HTML;
  }

}