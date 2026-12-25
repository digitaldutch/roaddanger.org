<?php

class HtmlBuilder {

  public static function getHTMLBeginMain(string $pageTitle='', string $head='', string $initFunction='',
      bool $showButtonAdd=false, string $htmlHeaderSelect=''): string {
    global $VERSION;

    $texts = translateArray(['Cookie_warning', 'More_info', 'Accept', 'Add', 'Search']);

    if (! empty($pageTitle)) $title = $pageTitle . ' | ' . WEBSITE_NAME;
    else $title = WEBSITE_NAME;

    $initScript = ($initFunction !== '') ? "<script>document.addEventListener('DOMContentLoaded', $initFunction)</script>" : '';

    $cookiesAccepted = $_COOKIE['cookiesAccepted'] ?? null === '1';

    if (! $cookiesAccepted) {
      $cookieWarning = <<<HTML
    <div id="cookieWarning" class="flexRow">
      <div>{$texts['Cookie_warning']}
        <a href="/about/#cookies" style="text-decoration: underline; color: inherit;">{$texts['More_info']}</a>
      </div>
      <div class="button" onclick="acceptCookies();">{$texts['Accept']}</div>
    </div>
HTML;
    } else $cookieWarning = '';

    // Shown by Filter.js on pages that have filters. Opens the filters with the search field.
    $buttons = <<<HTML
<div id="buttonSearchHeader" class="buttonHeader" style="display: none;" data-tippy-content="{$texts['Search']}" onclick="filter.showFilters(true);">
  <div class="buttonIcon bgSearchWhite"></div>
</div>
HTML;
    if ($showButtonAdd) {
      $buttons .= <<<HTML
<div id="buttonNewCrash" class="buttonHeader buttonImportant" onclick="showNewCrashForm();">
  <div class="buttonIcon bgAdd"></div>
  <div class="hideOnMobile buttonInsideMargin">{$texts['Add']}</div>
</div>
HTML;
    }

    $websiteName = WEBSITE_NAME;

    global $database;
    global $user;

    // Add countries
    $countryOptions = '';
    foreach ($database->countries as $country) {
      $class = $country['id'] === $user->countryId ? "class='menuSelected'" : '';
      $countryOptions .= "<div $class onclick=\"selectLocation('{$country['id']}')\"><div class='menuIcon' style='margin-right: 5px;background-image: url({$country['flagFile']});'></div>{$country['name']}</div>";
    }

    $languages = $database->fetchAll("SELECT id, name FROM languages ORDER BY name;");
    $languageOptions = '';
    $languageNavItems = '';
    foreach ($languages as $language) {
      $class = $language['id'] === $user->languageId ? "class='menuSelected'" : '';
      $languageOptions .= "<div $class onclick=\"setLanguage('{$language['id']}')\">{$language['name']}</div>";

      $classNav = 'navItem' . ($language['id'] === $user->languageId ? ' menuSelected' : '');
      $languageNavItems .= "<div class='$classNav' onclick=\"setLanguage('{$language['id']}')\">{$language['name']}</div>";
    }

    $navigation = self::getNavigation($languageNavItems);

    $texts = translateArray(['Log_out', 'Log_in', 'Account', 'Moderations', 'Location', 'Language']);

    $languageId = htmlspecialchars((string)$user->languageId);
    $countryId = htmlspecialchars((string)$user->countryId);

    return <<<HTML
<!DOCTYPE html>
<html lang="$languageId" data-country="$countryId">
<head>
<link href="/main.css?v=$VERSION" rel="stylesheet" type="text/css">
<link rel="shortcut icon" type="image/png" href="/images/favicon.svg">
<script src="/scripts/popper.min.js"></script><script src="/scripts/tippy-bundle.umd.min.js"></script>
<script src='/js/utils.js?v=$VERSION'></script>
$head
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="utf-8">
<title>$title</title>

$initScript

</head>
<body style="overscroll-behavior-x: none;">
$navigation

<div class="flexToFullPage">

  <div id="topBar">
    <div style="display: inline-flex; align-items: center;">
      <span class="menuButtonBlack bgMenuWhite" onclick="toggleNavigation(event);"></span>
      <img id="spinnerHeader" src="/images/spinner.svg" style="display: none; height: 17px; margin-left: 5px;" alt="Spinner">
    </div>
  
    <div class="headerMain">
      <a href='/' class="pageTitle">$websiteName</a>        
  
      <div class="headerSelects">
      <div class="headerSelect">
        <div id="filterCountry" class="buttonHeader" style="display: none;" onclick="countryClick();">
          <img id="filterCountryFlag" src="/images/flags/un.svg" style="width: 15px; height: 15px; margin-right: 3px;">
          <div id="filterCountryName">nbsp;</div>
          <div class="inputArrowDownWhite"></div> 
        </div>     
          
        <div id="menuCountries" class="buttonPopupMenu">
          <div class="navigationSectionHeader">{$texts['Location']}</div>
          $countryOptions
        </div>      
      </div>
      $htmlHeaderSelect
      </div>
      
    </div>
   
    <div style="display: flex; position: relative; justify-self: flex-end;">
      $buttons
      
      <span class="profileButtonWrap" style="position: relative;">
        <div id="buttonProfileHeader" class="buttonHeader" onclick="profileClick(event);">
          <div id="profileInitials" class="profileInitials" style="display: none;"></div>
          <div id="buttonProfile" class="buttonIcon bgPersonWhite"></div>
          <div id="loginText" class="hideOnSmall buttonInsideMargin">...</div>
          <div id="loginName" class="hideOnSmall buttonInsideMargin"></div>
        </div>
  
        <div id="menuPerson" class="buttonPopupMenu">
          <div id="menuProfile" class="navigationSectionHeader"></div>
          <a href="/account">{$texts['Account']}</a>
          <a href="/moderations/" data-moderator>{$texts['Moderations']}<span class="countBadge moderationCount" style="display: none;"></span></a>
          <div id="menuLogin" onclick="showLoginForm();">{$texts['Log_in']}</div> 
          <div id="menuLogout" style="display: none;" onclick="logOut();">{$texts['Log_out']}</div>
        </div>
      </span>
  
      <span class="hideOnNarrow" style="position: relative;">
        <div id="buttonLanguages" class="buttonHeader" onclick="languageClick();">
          <div class="buttonIcon buttonInsideMargin bgLanguageWhite"></div>
        </div>
        
        <div id="menuLanguages" class="buttonPopupMenu" style="right: 0;">
          <div class="navigationSectionHeader">{$texts['Language']}</div>
          $languageOptions
        </div>
      </span>
  
    </div>
  </div>
  
  $cookieWarning
HTML;
  }

  public static function getHtmlFilterStatusBar(bool $transparent=true, string $htmlEnd=''): string {
    $textFilters = translate('Filters');

    $classTransparent = $transparent? 'filterBarTransparent' : '';

    return "<aside class='filterStatus $classTransparent'><button class='button buttonImportant buttonMobileSmall' onclick='filter.showFilters()'>{$textFilters}</button><div id='filterStatus' style='display: flex;'></div>{$htmlEnd}</aside>";
  }

  public static function getHTMLEnd($htmlEnd = ''): string {
    $forms = self::getHTMLConfirm() . self::getLoginForm() . self::getFormCrash() . self::getFormEditCrash() . self::getFormMergeCrash() .
      self::getFormEditPerson() . self::getFormQuestionnaires();
    return <<<HTML
</div>
    $htmlEnd 
    <div id="floatingMessage" onclick="closeMessage();">
      <div id="messageCloseCross" class="popupCloseCross"></div>
      <div id="messageText"></div>
    </div>
    <div style="clear: both;"></div>
   
    $forms
</body>
HTML;
  }

  public static function getHTMLConfirm(): string {
    $texts = translateArray(['Confirm', 'Ok', 'Cancel']);

    $formConfirm = <<<HTML
<div id="formConfirmOuter" class="popupOuter" style="z-index: 1000" onclick="closeConfirm();">
  <form id="formConfirm" class="floatingForm" onclick="event.stopPropagation();">

    <div id="confirmHeader" class="popupHeader">{$texts['Confirm']}</div>
    <div class="popupCloseCross" onclick="closeConfirm();"></div>

    <div id="confirmText" class="textMessage"></div>

    <div class="popupFooter">
      <button id="buttonConfirmOK" class="button" type="submit" autofocus>{$texts['Ok']}</button>
      <button id="buttonConfirmCancel" class="button buttonGray" type="button" onclick="closeConfirm();">{$texts['Cancel']}</button>
    </div>    

  </form>
</div>
HTML;

    return $formConfirm;
  }

  public static function getNavigation(string $languageNavItems=''): string {

    global $VERSION;
    global $VERSION_DATE;

    $texts = translateArray(['Admin', 'Crashes', 'Statistics', 'Translations', 'Long_texts', 'Other', 'Recent_crashes',
      'Child_victims', 'Mosaic', 'Year_overview', 'The_correspondent_week', 'Map', 'General',
      'Counterparty_in_crashes', 'Transportation_modes', 'Export_data', 'About_this_site', 'Humans', 'Moderations', 'Last_modified_crashes', 'Options',
      'Version', 'Questionnaires', 'Questionnaire_answers', 'Setup', 'Results', 'AI_prompt_builder', 'AI_tasks', 'Research',
      'Graphs_and_statistics', 'Media_humanization_test', 'Tools', 'Reframe', 'Language']);

    $websiteTitle = WEBSITE_NAME;

    return <<<HTML
<div id="navShadow" class="navShadow" onclick="closeNavigation()"></div>
<div id="navigation" onclick="closeNavigation();">
  <div class="navHeader">
    <div class="popupCloseCross closeCrossWhite" onclick="closeNavigation();"></div>
    <div class="navHeaderTop"><span class="pageTitle">{$websiteTitle}</span></div>      
  </div>
  <div style="overflow-y: auto;">
  
    <div class="navigationSection">
      <div class="navigationSectionHeader">{$texts['Crashes']}</div>
      <a id="nav_recent_crashes" href="/" class="navItem">{$texts['Recent_crashes']}</a>
      <a href="/child_victims" class="navItem">{$texts['Child_victims']}</a>
      <a href="/mosaic" class="navItem">{$texts['Mosaic']}</a>
      <a href="/map" class="navItem">{$texts['Map']}</a>
    </div>

    <div class="navigationSection">
      <div class="navigationSectionHeader">{$texts['Graphs_and_statistics']}</div>
      <a href="/statistics/year_overview" class="navItem">{$texts['Year_overview']}</a>
      <a href="/statistics/media_humanization" class="navItem">{$texts['Media_humanization_test']}</a>
      <a href="/statistics/counterparty" class="navItem">{$texts['Counterparty_in_crashes']}</a>
      <a href="/statistics/transportation_modes" class="navItem">{$texts['Transportation_modes']}</a>
      <a href="/statistics/general" class="navItem">{$texts['General']}</a>
    </div>

    <div class="navigationSection">
      <div class="navigationSectionHeader">{$texts['Research']}</div>
      <a href="/research/questionnaires/setup" class="navItem" data-admin>{$texts['Questionnaires']} · {$texts['Setup']}</a>
      <a href="/research/questionnaires/" class="navItem">{$texts['Questionnaires']} · {$texts['Results']}</a>
    </div>

    <div class="navigationSection">
      <div class="navigationSectionHeader">{$texts['Tools']}</div>
      <a href="/reframe" target="tools" class="navItem">{$texts['Reframe']}</a>
    </div>

    <div class="navigationSection">
      <div class="navigationSectionHeader">{$texts['Other']}</div>      
      <a href="/decorrespondent" class="navItem">{$texts['The_correspondent_week']}</a>
      <a href="/export/" class="navItem">{$texts['Export_data']}</a>
      <a href="/about/" class="navItem">{$texts['About_this_site']}</a>
    </div>

    <div class="navigationSection navLanguage">
      <div class="navigationSectionHeader">{$texts['Language']}</div>
      $languageNavItems
    </div>

    <div id="navigationAdmin" data-moderator>    
      <div class="navigationSectionHeader">{$texts['Admin']}</div>
  
      <div class="navigationSection">
        <a href="/moderations/" class="navItem">{$texts['Moderations']}<span class="countBadge moderationCount" style="display: none;"></span></a>
        <a href="/admin/humans" class="navItem" data-admin>{$texts['Humans']}</a>
        <a href="/admin/api_tokens" class="navItem" data-admin>API tokens</a>
        <a href="/admin/translations/" class="navItem" data-moderator>{$texts['Translations']}</a>
        <a href="/admin/longtexts/" class="navItem" data-admin>{$texts['Long_texts']}</a>
        <a href="/research/ai_prompt_builder/" class="navItem" data-admin>{$texts['AI_prompt_builder']}</a>        
        <a href="/research/ai_tasks/" class="navItem" data-admin>{$texts['AI_tasks']}</a>        
        <a href="/research/questionnaires/answer" class="navItem" data-admin>{$texts['Questionnaire_answers']}</a>
        <a href="/last_changed" class="navItem" data-moderator>{$texts['Last_modified_crashes']}</a>
      </div>      
    </div>
    
    <div class="navFooter">
     {$texts['Version']} $VERSION · $VERSION_DATE 
    </div>   
 
  </div>  
</div>
HTML;
  }

  public static function getFilterSidebar(bool $addPersons=true, bool $addHealth=true): string {
    $texts = translateArray(['Filters', 'Show_results', 'Clear_filters', 'Child', 'Dead_(adjective)', 'Injured', 'Search', 'Source', 'Search_text_hint', 'User_Id']);

    $htmlSearchPeriod = self::getFilterPeriodHtml();
    $htmlSearchPersons = $addPersons? self::getSearchPersonsHtml() : '';

    $htmlHealth = '';
    if ($addHealth) {
      $htmlHealth = <<<HTML
      <span id="searchPersonHealthDead" class="menuButtonBlack toolbarItem active bgDeadWhite" data-tippy-content="{$texts['Dead_(adjective)']}" onclick="selectSearchPersonDead();"></span>      
      <span id="searchPersonHealthInjured" class="menuButtonBlack toolbarItem active bgInjuredWhite" data-tippy-content="{$texts['Injured']}" onclick="selectSearchPersonInjured();"></span>
HTML;
    }

    return <<<HTML
<div id="filtersShadow" class="navShadow" onclick="closeFilters()"></div>

<div id="filters">
  <div class="filtersHeader">
    <div class="popupCloseCross closeCrossWhite" onclick="closeFilters();"></div>
    <div class="">{$texts['Filters']}</div>
  </div>

  <div style="overflow-y: auto; height: 100%; padding: 5px;">
    
    <div style="display: flex; justify-content: space-between;">
      $htmlHealth
    
      <span id="searchPersonChild" class="menuButtonBlack active toolbarItem bgChildWhite" data-tippy-content="{$texts['Child']}" onclick="selectSearchPersonChild();"></span>      
    </div>
   
    <input id="searchText" class="filterItem active"  type="search" data-tippy-content="{$texts['Search_text_hint']}" placeholder="{$texts['Search']}" autocomplete="off">  

    $htmlSearchPeriod
    
    $htmlSearchPersons    
           
    <input id="searchSiteName" class="filterItem active" type="search" placeholder="{$texts['Source']}" autocomplete="off">

    <input id="searchUserId" class="filterItem" style="width: 100px;" type="number" placeholder="{$texts['User_Id']}">

    <div id="filterButton" class="button buttonImportant" style="width: 100%; margin: 0 0 10px 0;">{$texts['Show_results']}</div>

    <div id="filterButtonClear" class="button" style="width: 100%; margin-left: 0;">{$texts['Clear_filters']}</div>

  </div>
</div>        
HTML;
  }


  public static function getLoginForm(): string {
    $texts = translateArray(['Cancel', 'Email', 'Log_in_or_register', 'First_name', 'Last_name', 'Password', 'Confirm_password', 'Log_in',
      'Register', 'Stay_logged_in', 'Forgot_password']);

    return <<<HTML
<div id="formLogin" class="popupOuter">
  <form id="formLoginInner" class="formFullPage" onclick="event.stopPropagation();" onsubmit="checkLogin(); return false;">

    <div class="popupHeader">{$texts['Log_in_or_register']}</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>
    
    <div id="spinnerLogin" class="spinner"></div>

    <label for="loginEmail">{$texts['Email']}</label>
    <input id="loginEmail" class="popupInput" type="email" autocomplete="email">
    
    <div id="divFirstName" class="displayNone flexColumn">
      <label for="loginFirstName">{$texts['First_name']}</label>
      <input id="loginFirstName" class="popupInput" autocomplete="given-name" type="text">
    </div>
  
    <div id="divLastName" class="displayNone flexColumn">
      <label for="loginLastName">{$texts['Last_name']}</label>
      <input id="loginLastName" class="popupInput" autocomplete="family-name" type="text">
    </div>
    
    <label for="loginPassword">{$texts['Password']}</label>
    <input id="loginPassword" class="popupInput" type="password" autocomplete="current-password">

    <div id="divPasswordConfirm" class="displayNone flexColumn">
      <label for="loginPasswordConfirm">{$texts['Confirm_password']}</label>
      <input id="loginPasswordConfirm" class="popupInput" type="password" autocomplete="new-password">
    </div>   
    
    <label><input id="stayLoggedIn" type="checkbox" checked>{$texts['Stay_logged_in']}</label>

    <div id="loginError" class="formError"></div>

    <div class="popupFooter">
      <input id="buttonLogin" type="submit" class="button" style="margin-left: 0;" value="{$texts['Log_in']}">
      <input id="buttonRegistreer" type="button" class="button buttonGray" value="{$texts['Register']}" onclick="checkRegistration();">
      <input type="button" class="button buttonGray" value="{$texts['Cancel']}" onclick="closePopupForm();">

      <span onclick="loginForgotPassword()" style="margin-left: auto; text-decoration: underline; cursor: pointer;">{$texts['Forgot_password']}</span>
    </div>
    
  </form>
</div>  
HTML;
  }

  public static function getFormEditCrash(): string {
    $texts = translateArray(['Article', 'Crash', 'Fetch_article', 'Link_url', 'Title', 'Media_source',
      'Full_text', 'Continue_to_crash_data', 'Ai_extract_info', 'Extracting_crash_data',
      'Photo_link_url', 'Same_as_article', 'Select_humans', 'Publication_date', 'Text', 'Date', 'Involved_humans',
      'Animals', 'Traffic_jam_disruption', 'One-sided_crash',
      'Location', 'Characteristics', 'Save', 'Cancel',
      'Fetching_web_page', 'Full_text_info', 'Link_info', 'Crash_date_info', 'Edit_location_instructions', 'Remove_location', 'Read_data_from_article', 'Clean_up_with_ai', 'Bookmarklet_in_add_window']);

    $htmlLocation = self::getSearchLocationHtml( 'editCrashCountry');

    return <<<HTML
<div id="formEditCrash" class="popupOuter">

  <form class="formFullPage" onclick="event.stopPropagation();">
    
    <div id="editHeader" class="popupHeader"></div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>

    <div class="editTabs">
      <div id="tabEditArticle" class="editTab editTabSelected" onclick="showEditTab('article');">{$texts['Article']}</div>
      <div id="tabEditCrash" class="editTab" onclick="showEditTab('crash');">{$texts['Crash']}</div>
    </div>

    <div style="overflow-y: auto; padding: 3px; margin: -3px;">
    <div id="panelEditArticle" class="flexColumn">

      <div id="articleInfo" class="smallFont" style="text-align: right;"></div>


      <input id="articleIDHidden" type="hidden">
  
      <div class="labelDiv">
        <label for="editArticleUrl">{$texts['Link_url']}</label>
        <span class="iconTooltip" data-tippy-content="{$texts['Link_info']}"></span>
      </div>

      <div style="display: flex;">
        <input id="editArticleUrl" class="popupInput" type="url" maxlength="1000" autocomplete="off">
        <div class="button buttonLine" onclick="getArticleMetaData();">{$texts['Fetch_article']}</div>
      </div>
  
      <div class="smallFont" style="margin-top: 4px;"><a href="/quickadd/" target="quickadd" style="text-decoration: underline;">{$texts['Bookmarklet_in_add_window']}</a></div>

      <div id="spinnerMeta" class="spiderBackground">
        <div class="popupHeader">{$texts['Fetching_web_page']}</div>
        <div id="spiderResults"></div> 
      </div>
  
      <label for="editArticleSiteName">{$texts['Media_source']}</label>
      <input id="editArticleSiteName" class="popupInput" type="text" maxlength="200" autocomplete="off">
     
      <label for="editArticleTitle">{$texts['Title']}</label>
      <input id="editArticleTitle" class="popupInput" type="text" maxlength="500" autocomplete="off">
  
      <label for="editArticleUrlImage">{$texts['Photo_link_url']}</label>
      <input id="editArticleUrlImage" class="popupInput" type="url" maxlength="1000" autocomplete="off">
      
      <label for="editArticleDate">{$texts['Publication_date']}</label>
      <input id="editArticleDate" class="popupInput" type="date" autocomplete="off">

      <div class="labelDiv">
        <label for="editArticleAllText">{$texts['Full_text']}</label>
        <span class="iconTooltip" data-tippy-content="{$texts['Full_text_info']}"></span>
      </div>
      <div style="position: relative; display: flex;">
        <textarea id="editArticleAllText" maxlength="10000" style="height: 150px; resize: vertical;" class="popupInput" autocomplete="off"></textarea>
        <div id="spinnerCleanUp" class="spinnerOverlay"><img src="/images/spinner_black.svg" alt="Spinner"></div>
      </div>
      <div>
        <span id="buttonCleanUpWithAi" class="button buttonGray buttonLine" role="button" style="margin: 8px 0 0 0;" onclick="cleanArticleTextWithAI(false);">{$texts['Clean_up_with_ai']}</span>
      </div>
    </div>

    <div id="panelEditCrash" class="flexColumn" style="display: none;">
      <div id="spinnerExtractData" class="spinnerLine" style="margin: 60px 0; flex-direction: column; align-items: center;">
        <img src="/images/spinner_black.svg" style="height: 40px;" alt="Spinner">
        <div style="margin-top: 15px;">{$texts['Extracting_crash_data']}</div>
      </div>

      <div id="crashFields" class="flexColumn">
      <div id="buttonReadFromArticle" style="display: none;">
        <span class="button buttonGray buttonLine" role="button" style="margin: 0 0 8px 0;" onclick="readCrashDataFromArticle();">{$texts['Read_data_from_article']}</span>
      </div>
      <div id="ai_extract_info" class="smallFont aiDoneNotice">{$texts['Ai_extract_info']}</div>
      <div id="similarCrashes" class="smallFont similarNotice" style="display: none;"></div>

      <input id="crashIDHidden" type="hidden">

      <div class="labelDiv">
        <label for="editCrashDate">{$texts['Date']}</label>
        <span class="iconTooltip" data-tippy-content="{$texts['Crash_date_info']}"></span>
      </div>
      <div style="display: flex;">
        <input id="editCrashDate" class="popupInput" type="date" autocomplete="off">
        <span class="button buttonGray buttonLine" onclick="copyCrashDateFromArticle();">{$texts['Same_as_article']}</span>
      </div>
          
      <div class="labelDiv editSection">
        <div>{$texts['Involved_humans']}</div>
        <div id="editCrashPersons"></div>
        <div class="button buttonGray" role="button" style="margin: 5px 0;" onclick="showSelectHumansForm();">{$texts['Select_humans']}</div>
      </div>

      <div class="labelDiv editSection">
        <div>{$texts['Characteristics']}</div>
        <div style="display: flex;">
          <span id="editCrashUnilateral" class="menuButton bgUnilateral" data-tippy-content="{$texts['One-sided_crash']}" onclick="toggleSelectionButton(this);"></span>      
          <span id="editCrashPet" class="menuButton bgPet" data-tippy-content="{$texts['Animals']}" onclick="toggleSelectionButton(this);"></span>      
          <span id="editCrashTrafficJam" class="menuButton bgTrafficJam" data-tippy-content="{$texts['Traffic_jam_disruption']}" onclick="toggleSelectionButton(this);"></span>      
        </div>
      </div>
      
      <div class="labelDiv editSection">
        <div>{$texts['Location']}
        <span class="iconTooltip" data-tippy-content="{$texts['Edit_location_instructions']}"></span></div>

        <input id="editCrashLatitude" type="hidden"><input id="editCrashLongitude" type="hidden"><input id="editCrashLocationAccuracy" type="hidden">
        <div style="display: flex; align-items: center; gap: 10px; margin-top: 3px;">
          $htmlLocation
          <div id="locationDescription" class="smallFont"></div>
        </div>

        <div style="position: relative;">
          <div style="position: absolute; z-index: 1; top: 10px; left: 10px; user-select: none;">
            <div class="buttonMap bgZoomIn" onclick="zoomEditMap(1);"></div>
            <div class="buttonMap bgZoomOut" onclick="zoomEditMap(-1);"></div>
          </div>
          <button id="buttonRemoveLocation" type="button" class="button buttonGray buttonTiny" style="display: none; position: absolute; z-index: 1; bottom: 25px; left: 5px;" onclick="removeCrashLocation();">{$texts['Remove_location']}</button>
          <div id="mapEdit"></div>
        </div>

      </div>

      </div>
    </div>
    </div>

    <div class="popupFooter">
      <input id="buttonContinueCrashData" type="button" class="button" style="display: none;" value="{$texts['Continue_to_crash_data']}" onclick="showEditTab('crash');">
      <input id="buttonSaveArticleCrash" type="button" class="button" value="{$texts['Save']}" onclick="saveArticleCrash();">
      <input id="buttonCancelEdit" type="button" class="button buttonGray" value="{$texts['Cancel']}" onclick="closePopupForm();">
    </div>    
  </form>
  
</div>
HTML;
  }

  public static function getFormCrash(): string {
    $crashDetails = translate('Crash');
    return <<<HTML
<div id="formCrash" class="popupOuter">

  <div class="formFixedBack" onclick="event.stopPropagation();">    
    <div onclick="closeCrashDetails()" class="popupBackHeader">
      <div class="buttonBack"></div>
      <div>$crashDetails</div>
    </div>
    
    <div style="overflow-y: auto; padding: 3px; margin: -3px;">
      <div id="crashDetails" class="flexColumn"></div>    
    </div>      
  </div>
  
</div>
HTML;
  }

  public static function getFormQuestionnaires(): string {

    return <<<HTML
<div id="formQuestions" class="popupOuter" onclick="closePopupForm();">

  <div class="formFullPage" onclick="event.stopPropagation();">

    <input id="questionsArticleId" type="hidden">
    
    <div class="popupHeader">Article questions</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>
    
    <div style="text-align: right;">
      <div class="button buttonGray" onclick="nextArticleQuestion(false);">Previous article</div>
      <div class="button buttonGray" onclick="nextArticleQuestion(true);">Next article</div>
      <div class="button" onclick="aiAnswerQuestionnaires();">Answer with AI</div>
    </div>    
    
    <div id="spinnerAI" class="spinnerLine"><img src="/images/spinner_black.svg"></div>

    <div id="articleQuestions" class="flexColumn">Loading...</div>
                    
    <div class="sectionHeader">Crash <span id="buttonEditCrash" class="link" style="font-weight: normal; margin-bottom: 5px;">view/edit</span></div>
    <div id="questionsCrashButtons" style="display: flex;"></div>

    <div class="sectionHeader">Article link</div>
    <div id="questionsArticle"></div>

    <div class="sectionHeader">Article title</div>
    <div id="questionsArticleTitle" class="readOnlyInput"></div>
    
    <div class="sectionHeader">Article text</div>
    <div id="questionsArticleText" class="readOnlyInput" style="overflow-y: auto;"></div>
        
  </div>
  
</div>
HTML;
  }

  public static function getFormMergeCrash(): string {
    $texts = translateArray(['Cancel', 'Merge', 'Merge_crashes', 'Search', 'Merge_crashes_explanation', 'Merge_remove_crash',
      'Merge_keep_crash', 'Merge_swap', 'Merge_no_similar']);

    return <<<HTML
<div id="formMergeCrash" class="popupOuter" onclick="closePopupForm();">

  <form class="formFullPage" onclick="event.stopPropagation();">
    
    <div id="mergeHeader" class="popupHeader">{$texts['Merge_crashes']}</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>

    <div id="mergeExplanation" class="smallFont">{$texts['Merge_crashes_explanation']}</div>

    <div class="flexColumn">
      <div id="mergeFromHeader" class="formSubHeader">{$texts['Merge_remove_crash']}</div>
      <div id="mergeCrashFrom" class="crashRow mergeRemove"></div>
    </div>

    <div style="text-align: center;">
      <span id="buttonMergeSwap" class="button buttonGray buttonLine" role="button" style="display: none; margin: 5px 0 0 0;" data-tippy-content="{$texts['Merge_swap']}" onclick="swapMergeCrashes();">&#8645;</span>
    </div>

    <div id="mergeCrashSection" class="flexColumn">
      <div id="mergeToHeader" class="formSubHeader">{$texts['Merge_keep_crash']}</div>
      <div id="mergeCrashTo" class="crashRow mergeKeep"></div>
  
      <div class="flexRow">
        
        <div class="flexColumn" style="flex-grow: 1;">
          <label for="mergeCrashSearch">&nbsp;</label>
          <input id="mergeCrashSearch" class="popupInput" style="margin-right: 5px;" type="search" autocomplete="off"  placeholder="{$texts['Search']}" onkeyup="searchMergeCrashDelayed();">
        </div>
        
      </div>

      <div id="spinnerMerge" class="spinnerLine"><img src="/images/spinner.svg" alt="Spinner"></div>
      <div id="mergeListTitle" class="formSubHeader"></div>
      <div id="mergeSearchResults"></div>
      <div id="mergeEmptyHint" class="mergeSelectHint" style="display: none;">{$texts['Merge_no_similar']}</div>
    </div>
            
    <div class="popupFooter">
      <input id="buttonMergeArticle" type="button" class="button" value="{$texts['Merge']}" onclick="mergeCrash();" disabled>
      <input id="buttonMergeNoMatch" type="button" class="button buttonGray" style="display: none;" onclick="closePopupForm();">
      <input type="button" class="button buttonGray" value="{$texts['Cancel']}" onclick="closePopupForm();">
    </div>    
  </form>
  
</div>
HTML;
  }

  public static function getFormEditPerson(): string {
    $texts = translateArray(['Select_humans', 'Involved_humans', 'Add_human', 'Transportation_mode', 'Characteristics',
      'Child', 'Intoxicated', 'Drive_on_or_fleeing', 'Injury',
      'Close', 'Delete', 'Add']);

    return <<<HTML
<div id="formEditPerson" class="popupOuter" style="z-index: 501;" onclick="closeEditPersonForm();">

  <div class="formFullPage" onclick="event.stopPropagation();">
    
    <div class="popupHeader">{$texts['Select_humans']}</div>
    <div class="popupCloseCross" onclick="closeEditPersonForm();"></div>

    <div class="formSubHeader">{$texts['Add_human']}</div>

    <div style="border: solid 1px #000; border-radius: 5px; padding: 5px 5px 8px 5px;">
      <div>
        <div>{$texts['Transportation_mode']}</div> 
        <div id="personTransportationButtons" style="display: flex;"></div>
      </div>
              
      <div class="labelDiv">
        <div>{$texts['Injury']}</div> 
        <div id="personHealthButtons" style="display: flex;"></div>
      </div>
  
      <div class="labelDiv">
        <div>{$texts['Characteristics']}</div> 
        <div style="display: flex;">
          <span id="editPersonChild" class="menuButton bgChild" data-tippy-content="{$texts['Child']}" onclick="toggleSelectionButton(this)"></span>            
          <span id="editPersonUnderInfluence" class="menuButton bgAlcohol" data-tippy-content="{$texts['Intoxicated']}" onclick="toggleSelectionButton(this)"></span>            
          <span id="editPersonHitRun" class="menuButton bgHitRun" data-tippy-content="{$texts['Drive_on_or_fleeing']}" onclick="toggleSelectionButton(this)"></span>            
        </div>
      </div>
  
      <div style="margin-top: 5px;">
        <input type="button" class="button" value="{$texts['Add']}" onclick="addHuman();">
      </div>
    </div>
    
    <div class="formSubHeader">{$texts['Involved_humans']}</div>
    <div id="crashPersons" style="display: flex; justify-content: center;"></div>
                
    <div class="popupFooter">
      <input id="buttonCloseEditPerson" type="button" class="button buttonGray" value="{$texts['Close']}" onclick="closeEditPersonForm();">
    </div>    
  </div>
  
</div>
HTML;
  }

  public static function getFormEditUser(): string {

    $texts = translateArray(['Save', 'Cancel', 'Edit_human', 'Helper', 'Moderator', 'Administrator', 'Email', 'First_name',
      'Last_name', 'Permission']);

    return
      <<<HTML
<div id="formEditUser" class="popupOuter" onclick="closePopupForm();">
  <form class="formFullPage" onclick="event.stopPropagation();">
    
    <div id="editHeader" class="popupHeader">{$texts['Edit_human']}</div>
    <div class="popupCloseCross" onclick="closePopupForm();"></div>

    <input id="userID" type="hidden">

    <label for="userEmail">{$texts['Email']}</label>
    <input id="userEmail" class="inputForm" style="margin-bottom: 10px;" type="text"">
      
    <label for="userFirstName">{$texts['First_name']}</label>
    <input id="userFirstName" class="inputForm" style="margin-bottom: 10px;" type="text"">
  
    <label for="userLastName">{$texts['Last_name']}</label>
    <input id="userLastName" class="inputForm" style="margin-bottom: 10px;" type="text"">

    <label for="userPermission">{$texts['Permission']}</label>
    <select id="userPermission">
      <option value="0">{$texts['Helper']} (crashes are moderated)</option>
      <option value="2">{$texts['Moderator']} (can edit all crashes)</option>
      <option value="1">{$texts['Administrator']}</option>
    </select>
    
    <div class="popupFooter">
      <input type="button" class="button" value="{$texts['Save']}" onclick="saveUser();">
      <input type="button" class="button buttonGray" value="{$texts['Cancel']}" onclick="closePopupForm();">
    </div>    
  </form>
</div>
HTML;
  }

  public static function pageMap(): string {
    // Filled by loadMapCountryStats() in main.js
    $htmlCountryStats = "<a id='mapCountryStats' style='display: none;'></a>";
    $htmlFiltersStatus = HtmlBuilder::getHtmlFilterStatusBar(transparent: false, htmlEnd: $htmlCountryStats);
    $htmlFilters = HtmlBuilder::getFilterSidebar();

    return $htmlFilters . $htmlFiltersStatus . "<div id='mapMain'></div>";
  }

  public static function pageStatsGeneral(): string {
    $texts = translateArray(['Statistics', 'General', 'Crashes', 'Stats_year', 'Stats_years', 'All', 'Stats_auto', 'Transportation_modes',
      'Stats_top_countries', 'Stats_top_media']);

    $htmlFilterStatusBar = self::getHtmlFilterStatusBar();
    $htmlFilters = HtmlBuilder::getFilterSidebar();

    return <<<HTML
$htmlFilters
<div id="pageMain">
  <div class="pageInner pageInnerWide">
    <div class="pageSubTitle">{$texts['Statistics']} - {$texts['General']}</div>

    $htmlFilterStatusBar

    <div class="statsPage">
      <div id="statsCards" class="statsCards"></div>

      <div class="statsSection">
        <div class="statsSectionHeader">
          <h2>{$texts['Crashes']}</h2>
          <div class="statsToggle statsRange">
            <span class="statsToggleButton statsToggleSelected" data-range="auto" onclick="setStatsTimelineRange('auto')">{$texts['Stats_auto']}</span>
            <span class="statsToggleButton" data-range="1" onclick="setStatsTimelineRange(1)">1 {$texts['Stats_year']}</span>
            <span class="statsToggleButton" data-range="2" onclick="setStatsTimelineRange(2)">2 {$texts['Stats_years']}</span>
            <span class="statsToggleButton" data-range="5" onclick="setStatsTimelineRange(5)">5 {$texts['Stats_years']}</span>
            <span class="statsToggleButton" data-range="10" onclick="setStatsTimelineRange(10)">10 {$texts['Stats_years']}</span>
            <span class="statsToggleButton" data-range="all" onclick="setStatsTimelineRange('all')">{$texts['All']}</span>
          </div>
        </div>
        <div id="statsTimeline"></div>
      </div>

      <div class="statsSection">
        <div class="statsSectionHeader"><h2>{$texts['Transportation_modes']}</h2></div>
        <div id="statsTransportation"></div>
      </div>

      <div class="statsSection" id="statsTopCountriesSection">
        <div class="statsSectionHeader"><h2>{$texts['Stats_top_countries']}</h2></div>
        <div id="statsTopCountries"></div>
      </div>
      <div class="statsSection" id="statsTopMediaSection">
        <div class="statsSectionHeader"><h2>{$texts['Stats_top_media']}</h2></div>
        <div id="statsTopMedia"></div>
      </div>

      <div id="spinnerLoad"><img src="/images/spinner.svg" alt="spinner"></div>
    </div>

  </div>
</div>
HTML;
  }

  public static function pageChildVictims(): string {
    global $user;
    $texts = translateArray(['Child_victims', 'Stats_dead', 'Stats_injured', 'Transportation_modes', 'Counterparty']);
    $intro = $user->translateLongText('child_victims_info');

    return <<<HTML

<div id="pageMain" class="childVictimsPage">

  <div class="pageSubTitle"><img src="/images/child_white.svg" alt="" style="height: 20px; position: relative; top: 2px;"> {$texts['Child_victims']}</div>

  <div class="pageInner">
    <div id="statsCards" class="statsCards"></div>

    <div class="childVictimsInfo">$intro</div>

    <div class="childVictimsFilter">
      <button type="button" id="filterChildDead" onclick="selectFilterChildVictims(this);"><img src="/images/persondead_white.svg" alt="">{$texts['Stats_dead']}</button>
      <button type="button" id="filterChildInjured" onclick="selectFilterChildVictims(this);"><img src="/images/person_injured_white.svg" alt="">{$texts['Stats_injured']}</button>
    </div>

    <div class="childVictimsBars">
      <div class="statsSection" style="display: none;">
        <div class="statsSectionHeader"><h2>{$texts['Transportation_modes']}</h2></div>
        <div id="childVictimsModes"></div>
      </div>
      <div class="statsSection" style="display: none;">
        <div class="statsSectionHeader"><h2>{$texts['Counterparty']}</h2></div>
        <div id="childVictimsPartners"></div>
      </div>
    </div>

    <div id="childVictimsYears" class="childVictimsYears"></div>
    <div id="childVictimsList"></div>
  </div>

  <div id="spinnerLoad"><img src="/images/spinner.svg" alt="spinner"></div>
   
</div>
HTML;
  }

  public static function pageMosaic(): string {
    $htmlFiltersStatus = HtmlBuilder::getHtmlFilterStatusBar();
    $htmlFilters = HtmlBuilder::getFilterSidebar();

    return <<<HTML
$htmlFilters
<div id="pageMain">
  $htmlFiltersStatus
  
  <div id="cards"></div>
  <div id="spinnerLoad"><img src="/images/spinner.svg"></div>
</div>
HTML;

  }
  public static function pageHumanizationTest(): string {
    global $user;

    $texts = translateArray(['Media_humanization_test']);

    return <<<HTML
<div id="pageMain">

  <div style="width: 100%; max-width: 700px;">

  <div style="display: flex; flex-direction: column; align-items: center">
    <div style="text-align: left;">
      <div class="pageSubTitleFont">{$texts['Media_humanization_test']}</div>
    </div>
  </div>
  
  <div id="contentLoaded" style="display: none;">
  
    <p>The media humanization test measures how media report on traffic crashes. 
 
Articles are scored based on a list of questions.
For full humanization, each question must be answered “Yes”.</p>

    <div id="graphMediaHumanizationQuestions"></div>
    
    <p>
An article’s score is determined by the number of consecutive “Yes” answers.
Scoring stops at the first “No”. 

The more questions answered with “Yes,” the more human-centered the article is.

More detailed analysis is available in the <a href="/research/questionnaires/">Research results section</a>, where you can explore filters, grouping options, and additional metrics.
    
</p>
    
    <h2>Article scores over time</h2>
    <p>This graph shows how article scores have changed over time.
Each article is classified based on how many questions were answered “Yes”.
</p>

    <div id="graphMediaHumanization" style="position: relative;"></div>

    <h2>Test: Colors reversed</h2>
    <div id="graphMediaHumanizationReversed" style="position: relative;"></div>

    <h2>Test: New colors: green = good, red = bad</h2>
    <div id="graphMediaHumanizationGreenToRed" style="position: relative;"></div>

    <h2>Test: Use average score</h2>
    <p>This graph shows the average number of questions answered “Yes” per article over time.
Higher values indicate that articles more consistently frame traffic crashes in human-centered language.</p>
    
    <div id="graphMediaHumanizationAverage" style="position: relative;"></div>

    <h2>Test: Show results in 0 to 5 stars scale.)</h2>
    <div id="graphMediaHumanizationStars" style="position: relative;"></div>
      
  </div>
  
  <div id="spinnerLoad"><img src="/images/spinner.svg" alt="Spinner"></div>
  </div>
</div>
HTML;
  }

  public static function pageStatsCrashPartners(): string {
    $texts = translateArray(['Counterparty_in_crashes', 'Always', 'days', 'the_correspondent_week', 'Custom_period',
      'Help_improve_data_accuracy', 'Child', 'Injury', 'Injured', 'Dead_(adjective)', 'Search_text_hint',
      'Search']);

    global $user;
    $infoText = $user->translateLongText('counter_party_info');

    $htmlFilterStatusBar = self::getHtmlFilterStatusBar();
    $htmlFilters = HtmlBuilder::getFilterSidebar(addPersons: false);

    return <<<HTML
$htmlFilters
<div id="pageMain">

  <div style="width: 100%; max-width: 700px;">

  <div style="display: flex; flex-direction: column; align-items: center">
    <div style="text-align: left;">
      <div class="pageSubTitleFont">{$texts['Counterparty_in_crashes']}</div>
      <div class="smallFont" style="text-decoration: underline; cursor: pointer" onclick="togglePageInfo();">{$texts['Help_improve_data_accuracy']}</div>
    </div>
  </div>
  
  <div id="pageInfo" style="display: none; margin: 10px 0;">
    $infoText
  </div>

  <div id="statistics">
  
    $htmlFilterStatusBar

    <div id="graphWrapper" style="display: none; margin-top: 10px; padding: 5px;">
      <div id="graphPartners" style="position: relative;"></div>  
    </div>
   
  </div>
  
  <div id="spinnerLoad"><img src="/images/spinner.svg" alt="Spinner"></div>
  </div>
</div>
HTML;
  }

  public static function pageStatsTransportationModes(): string {
    $texts = translateArray(['Statistics', 'Transportation_modes', 'Transportation_mode', 'Child', 'Country',
      'Intoxicated', 'Drive_on_or_fleeing', 'Dead_(adjective)', 'Injured', 'Uninjured', 'Unknown', 'Search_text_hint',
      'Search']);

    $htmlFilterStatusBar = self::getHtmlFilterStatusBar();
    $htmlFilters = HtmlBuilder::getFilterSidebar(addPersons: false, addHealth: false);

    return <<<HTML
$htmlFilters
<div id="pageMain">
  <div class="pageInner">
    <div class="pageSubTitle">{$texts['Statistics']} - {$texts['Transportation_modes']}</div>
    
    <div id="statistics">
    
      $htmlFilterStatusBar   
  
      <table class="dataTable" style="margin-top: 10px;">
        <thead>
          <tr>
            <th style="text-align: left;">{$texts['Transportation_mode']}</th>
            <th><div class="flexRow" style="justify-content: flex-end;"><div class="iconSmall bgDeadWhite" data-tippy-content="{$texts['Dead_(adjective)']}"></div> <div class="hideOnMobile">{$texts['Dead_(adjective)']}</div></div></th>
            <th><div class="flexRow" style="justify-content: flex-end;"><div class="iconSmall bgInjuredWhite" data-tippy-content="{$texts['Injured']}"></div> <div  class="hideOnMobile">{$texts['Injured']}</div></div></th>
            <th><div class="flexRow" style="justify-content: flex-end;"><div class="iconSmall bgUninjured" data-tippy-content="{$texts['Uninjured']}"></div> <div  class="hideOnMobile">{$texts['Uninjured']}</div></div></th>
            <th><div class="flexRow" style="justify-content: flex-end;"><div class="iconSmall bgUnknownWhite" data-tippy-content="{$texts['Unknown']}"></div> <div  class="hideOnMobile">{$texts['Unknown']}</div></div></th>
            <th style="text-align: right;"><div class="iconSmall bgChildWhite" data-tippy-content="{$texts['Child']}"></div></th>
            <th style="text-align: right;"><div class="iconSmall bgAlcoholWhite" data-tippy-content="{$texts['Intoxicated']}"></div></th>
            <th style="text-align: right;"><div class="iconSmall bgHitRunWhite" data-tippy-content="{$texts['Drive_on_or_fleeing']}"></div></th>
          </tr>
        </thead>  
        <tbody id="tableStatsBody">
          
        </tbody>
      </table>      
    </div>
    <div id="spinnerLoad"><img src="/images/spinner.svg"></div>
  </div>
</div>
HTML;  }

  public static function getFilterPeriodHtml(): string {
    $texts = translateArray(['Always', 'Today', 'Yesterday', 'days', 'The_correspondent_week', 'Custom_period',
      'Crash_date', 'Start_date', 'End_date']);

    $lastYears = array_reverse(getLastYears(10));
    $optionsYears = '';
    foreach ($lastYears as $year) $optionsYears .= "<option value='{$year}'>{$year}</option>";

    return <<<HTML
<select id="searchPeriod" class="filterItem active" oninput="filter.setFilterFieldsVisibility();" data-tippy-content="{$texts['Crash_date']}">
  <option value="all" selected>{$texts['Always']}</option> 
  <option value="today">{$texts['Today']}</option> 
  <option value="yesterday">{$texts['Yesterday']}</option> 
  <option value="7days">7 {$texts['days']}</option> 
  <option value="30days">30 {$texts['days']}</option> 
  <option value="365days">365 {$texts['days']}</option>
  $optionsYears
  <option value="custom">{$texts['Custom_period']}</option>          
</select>

<input id="searchDateFrom" class="filterItem" type="date" data-tippy-content="{$texts['Start_date']}">
<input id="searchDateTo" class="filterItem" type="date" data-tippy-content="{$texts['End_date']}">
HTML;
  }

  public static function getSearchPersonsHtml($widthPixels=null): string {
    $texts = translateArray(['Humans']);

    $style = $widthPixels ? "style='width: {$widthPixels}px;'" : '';

    return <<<HTML
    <div id="searchPersons" $style>
      <div class="dropInputWrapper">
        <div class="dropInput" tabindex="0" onclick="toggleSearchPersons(event);" data-tippy-content="{$texts['Humans']}">
          <div id="inputSearchHumans" style="display: flex">{$texts['Humans']}</div>
          <div id="arrowSearchPersons" class="inputArrowDown"></div>  
        </div>
        
        <div id="searchSearchPersons" class="searchResultsPopup" onclick="event.stopPropagation();"></div>
      </div>      
    </div>
HTML;

  }

  public static function getCollapsableIntroHTML($intro, $readMoreVisible=false): string {
    $readMore = translate('Read_more');

    $style = $readMoreVisible ? "style='display: block;'" : '';
    return "<div id='sectionIntro' class='sectionIntro sectionCollapsed'>$intro</div>" .
      "<div id='introReadMore' class='readMore' onclick='showFullIntro();' $style>$readMore</div>";
  }

  private static function addFilterCountry($country, $selectedCountryId): string {
    $selected = $country['id'] === $selectedCountryId ? "selected" : '';
    return "<option value='{$country['id']}' $selected>{$country['name']}</option>";
  }

  public static function getSearchLocationHtml(string $elementId, string $selectedCountryId = ''): string {
    global $database;
    global $user;

    if ($selectedCountryId === '') $selectedCountryId = $user->countryId;

    $texts = translateArray(['Country']);

    $countryOptions = '';
    foreach ($database->countries as $country) {
      if ($country['id'] === 'UN') $countryOptions .= self::addFilterCountry($country, $selectedCountryId);
    }

    foreach ($database->countries as $country) {
      if ($country['id'] !== 'UN') $countryOptions .= self::addFilterCountry($country, $selectedCountryId);
    }

    return <<<HTML
<select id="$elementId" class="filterBarInput active" data-tippy-content="{$texts['Country']}">
  $countryOptions
</select>
HTML;
  }

  public static function pageRecent($pageType): string {
    $websiteInfo = translateLongText('website_info');

    $title = '';
    switch ($pageType){
      case PageType::lastChanged: $title = translate('Last_modified_crashes'); break;
      case PageType::deCorrespondent: $title = translate('The_correspondent_week') . '<br>14-20 jan. 2019'; break;
      case PageType::moderations: $title = translate('Moderations'); break;
      case PageType::recent: $title = translate('Recent_crashes'); break;
    }

    $pageTitle = WEBSITE_NAME;
    $introText = "<div id='pageSubTitle' class='pageSubTitle'>$title</div>";

    if (isset($websiteInfo) && in_array($pageType, [PageType::recent, PageType::lastChanged, PageType::deCorrespondent, PageType::crash])) {
      $introText .= self::getCollapsableIntroHTML($websiteInfo);
    }

    $htmlFiltersStatus = HtmlBuilder::getHtmlFilterStatusBar(transparent: false);
    $htmlFilters = HtmlBuilder::getFilterSidebar();

    return <<<HTML
$htmlFilters
<div id="pageMain">
  $htmlFiltersStatus

  <main class="pageInner">
    <a id="largeTitle" href="/">$pageTitle</a>
    $introText
    <div id="featuredGraph"></div>
       
    <div id="cards"></div>
    <div id="spinnerLoad"><img src="/images/spinner.svg"></div>
  </main>  
  
</div>
HTML;
  }

  public static function pageExport(): string {
    return <<<HTML
<div id="pageMain">
<div class="pageInner">
  <div class="pageSubTitle">Export</div>
  <div id="export">

    <h2>Download crash and article data</h2>

    <div>All crash data is available in gzip JSON format. The download is updated every 24 hours.
    </div>

    <div class="buttonBar" style="justify-content: center; margin-bottom: 10px;">
      <button class="button buttonImportant" onclick="downloadCrashesData();">Download crashes and articles</button>
    </div>
    <div id="exportAllTextOption" style="display: none; text-align: center; margin-bottom: 30px;">
      <div id="exportIncludeAllText" class="exportOption" onclick="this.classList.toggle('optionChecked');"><span class="checkbox"></span>Include the full text of the articles (field alltext). Only for moderators.</div>
    </div>
    <div id="spinnerLoad"><img src="/images/spinner.svg"></div>

    <h3>Automatic download</h3>

    <div>To download the data automatically, use this stable url:</div>
    <div class="codeBlockWrap" style="margin-bottom: 10px;">
      <pre class="codeBlock">https://roaddanger.org/api/crashes.json.gz</pre>
      <button class="codeCopyButton" onclick="copyCodeBlock(this);">Copy</button>
    </div>
    <ul>
      <li>The file is updated once a day. Download it once a day at most.</li>
      <li>The server supports <i>If-Modified-Since</i> and <i>ETag</i>. If the file did not change, the answer is 304 and nothing is downloaded.</li>
      <li>If the answer is 503, the file is being made. Try again after the number of seconds in the <i>Retry-After</i> header.</li>
    </ul>
    <div>Download only if the file is newer than your copy (curl):</div>
    <div class="codeBlockWrap">
      <pre class="codeBlock">curl -sS --fail -R -z roaddanger.json.gz -o roaddanger.json.gz https://roaddanger.org/api/crashes.json.gz</pre>
      <button class="codeCopyButton" onclick="copyCodeBlock(this);">Copy</button>
    </div>
    <div>Read the file in Python:</div>
    <div class="codeBlockWrap">
      <pre class="codeBlock">import gzip, json, urllib.request
with urllib.request.urlopen('https://roaddanger.org/api/crashes.json.gz') as response:
    data = json.loads(gzip.decompress(response.read()))
print(len(data['crashes']), 'crashes')</pre>
      <button class="codeCopyButton" onclick="copyCodeBlock(this);">Copy</button>
    </div>

    <h3>Data specification</h3>

    <div>The JSON file has one array <i>crashes</i>. Each crash has an array of <i>persons</i> and an array of <i>articles</i>.
    Only crashes and articles that are published are included (not the ones that wait for moderation). Example, shortened:</div>
    <div class="codeBlockWrap">
      <pre class="codeBlock">{
  "crashes": [
    {
      "id": 12345,
      "title": "Cyclist killed by a truck at a crossing",
      "text": "A 54-year-old cyclist died after a collision with a truck.",
      "date": "2026-10-26T00:00:00+01:00",
      "longitude": 6.0830,
      "latitude": 52.5125,
      "countryid": "NL",
      "unilateral": 0,
      "pet": 0,
      "trafficjam": 0,
      "persons": [
        {
          "id": 301,
          "groupid": 1,
          "transportationmode": 2,
          "health": 3,
          "child": 0,
          "underinfluence": 0,
          "hitrun": 0
        },
        {
          "id": 302,
          "groupid": 2,
          "transportationmode": 12,
          "health": 1,
          "child": 0,
          "underinfluence": 0,
          "hitrun": 0
        }
      ],
      "articles": [
        {
          "id": 9876,
          "sitename": "Example News",
          "publishedtime": "2026-10-26T14:30:00+01:00",
          "url": "https://example.com/news/cyclist-killed",
          "urlimage": "https://example.com/images/cyclist.jpg",
          "title": "Cyclist killed by a truck at a crossing",
          "summary": "A 54-year-old cyclist died after a collision with a truck."
        }
      ]
    }
  ]
}</pre>
      <button class="codeCopyButton" onclick="copyCodeBlock(this);">Copy</button>
    </div>

    <div>Crash</div>
    <table class="dataTable specFields">
      <thead><tr><th>field</th><th>type</th><th>description</th></tr></thead>
      <tbody>
        <tr><td>id</td><td>integer</td><td>Crash id. The page of a crash is https://roaddanger.org/ followed by the id.</td></tr>
        <tr><td>title</td><td>string</td><td>Title of the crash.</td></tr>
        <tr><td>text</td><td>string or null</td><td>Short description of the crash.</td></tr>
        <tr><td>date</td><td>string</td><td>Date of the crash, ISO 8601. The time is always 00:00 (the time of the crash is not known).</td></tr>
        <tr><td>longitude, latitude</td><td>number or null</td><td>Place of the crash in degrees (WGS 84). The accuracy of the place varies: in a town it can be the middle of the town.</td></tr>
        <tr><td>countryid</td><td>string or null</td><td>Country code of two letters, see the country table below. UN: unknown.</td></tr>
        <tr><td>unilateral</td><td>0, 1 or null</td><td>1: only one transportation mode was involved.</td></tr>
        <tr><td>pet</td><td>0 or 1</td><td>1: an animal was involved.</td></tr>
        <tr><td>trafficjam</td><td>0 or 1</td><td>1: the crash caused a traffic jam or disruption.</td></tr>
        <tr><td>persons</td><td>array</td><td>The people in the crash, see below.</td></tr>
        <tr><td>articles</td><td>array</td><td>The news reports about the crash, see below.</td></tr>
      </tbody>
    </table>

    <div>Persons</div>
    <table class="dataTable specFields">
      <thead><tr><th>field</th><th>type</th><th>description</th></tr></thead>
      <tbody>
        <tr><td>id</td><td>integer</td><td>Person id.</td></tr>
        <tr><td>groupid</td><td>integer or null</td><td>People in the same crash with the same groupid belong together, for example the same vehicle.</td></tr>
        <tr><td>transportationmode</td><td>integer</td><td>See the transportation mode table below.</td></tr>
        <tr><td>health</td><td>integer or null</td><td>See the health table below.</td></tr>
        <tr><td>child</td><td>integer or null</td><td>1: a child.</td></tr>
        <tr><td>underinfluence</td><td>0, 1 or null</td><td>1: under the influence of alcohol or drugs.</td></tr>
        <tr><td>hitrun</td><td>0, 1 or null</td><td>1: fled the scene.</td></tr>
      </tbody>
    </table>

    <div>Articles</div>
    <table class="dataTable specFields">
      <thead><tr><th>field</th><th>type</th><th>description</th></tr></thead>
      <tbody>
        <tr><td>id</td><td>integer</td><td>Article id.</td></tr>
        <tr><td>sitename</td><td>string</td><td>Name of the news website.</td></tr>
        <tr><td>publishedtime</td><td>string</td><td>Time the article was published, ISO 8601.</td></tr>
        <tr><td>url</td><td>string</td><td>Link to the article on the website of the publisher.</td></tr>
        <tr><td>urlimage</td><td>string</td><td>Link to the image of the article. Can be empty.</td></tr>
        <tr><td>title</td><td>string</td><td>Title of the article.</td></tr>
                <tr><td>summary</td><td>string</td><td>Short summary of the article.</td></tr>
        <tr><td>alltext</td><td>string or null</td><td>Full text of the article. Not in the public file (copyright). Only in the download for moderators, which has this extra field.</td></tr>
      </tbody>
    </table>

    
    <div class="specTables">
      <div>
        <div>Persons > transportation mode</div>
        <table class="dataTable">
          <thead>
          <tr><th>id</th><th>name</th></tr>
          </thead>
          <tbody id="tbodyTransportationMode"></tbody>
        </table>
      </div>

      <div>
        <div>Persons > health</div>
        <table class="dataTable">
          <thead>
          <tr><th>id</th><th>name</th></tr>
          </thead>
          <tbody id="tbodyHealth"></tbody>
        </table>
      </div>

      <div>
        <div>Crash > countryid</div>
        <table class="dataTable">
          <thead>
          <tr><th>id</th><th>name</th></tr>
          </thead>
          <tbody id="tbodyCountries"></tbody>
        </table>
      </div>
    </div>

    <h2>Research questions and answers</h2>

    <div>The research questions and answers are available in gzip JSON format. 
    The JSON contains two arrays: questions and answers, which are the tables from the database.
    Answers objects contain a field questionid which points to the question id field in the questions table. 
    The download is refreshed every 24 hours.
    </div> 

    <div class="buttonBar" style="justify-content: center; margin-bottom: 30px;">
      <button class="button buttonImportant" onclick="downloadResearchData();">Download research data</button>
    </div>  

    <h3>Data specification</h3>

    <div class="specTables">
      <div>
        <div>Answers > answered_by_type</div>
        <table class="dataTable">
          <thead>
          <tr><th>id</th><th>name</th></tr>
          </thead>
          <tbody id="tbodyAnswers">
            <tr><td>1</td><td>Human</td></tr>
            <tr><td>2</td><td>AI</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <h2>Import articles (API)</h2>

    <div>Organisations that collect articles about traffic crashes can send them to roaddanger.org. You need a token: ask the maintainer.
    For each article the server checks if we have it already (same source and id, same url, or same title on about the same day).
    If not, the data of the crash is read from the article by the AI (or you send it with the article), and the article is added
    to a crash that is the same, or a new crash is made. Imported crashes and articles wait for moderation and show the source as the one who added them.</div>

    <h3>Request</h3>
    <div>POST https://roaddanger.org/api/import with Content-Type application/json. The token is only read from the body.
    At most 50 articles per request. With <i>dryRun</i> true nothing is saved: you see what would happen.</div>
    <div class="codeBlockWrap">
      <pre class="codeBlock">{
  "token": "your token",
  "dryRun": false,
  "articles": [
    {
      "source": "mynewsarchive",
      "externalid": "A1234",
      "title": "Cyclist killed by a truck at a crossing",
      "alltext": "The text of the article...",
      "date": "2026-10-26T14:30:00+01:00",
      "sitename": "Example News",
      "url": "https://example.com/news/cyclist-killed"
    }
  ]
}</pre>
      <button class="codeCopyButton" onclick="copyCodeBlock(this);">Copy</button>
    </div>

    <table class="dataTable specFields">
      <thead><tr><th>field</th><th>description</th></tr></thead>
      <tbody>
        <tr><td>source</td><td>Required. Name of your source, letters, numbers, - and _.</td></tr>
        <tr><td>externalid</td><td>Id of the article in your system. An article with the same source and externalid is imported once.</td></tr>
        <tr><td>title</td><td>Required.</td></tr>
        <tr><td>alltext</td><td>Required. The text of the article (maximum 10,000 characters).</td></tr>
        <tr><td>date</td><td>Required. When the article was published, ISO 8601.</td></tr>
        <tr><td>sitename</td><td>Name of the news website or newspaper.</td></tr>
        <tr><td>url, urlimage</td><td>Link to the article and to its image. Can be empty if you have no link, but then we can only find duplicates on title.</td></tr>
        <tr><td>crash</td><td>Optional. The data of the crash, if you have it: date, countryid, latitude, longitude, locationaccuracy (metres), locationdescription,
        unilateral, pet, trafficjam and persons (with transportationmode, health, child, underinfluence, hitrun, groupid). The names and numbers of the data specification above can be used.
        Without it the AI reads the article. That is limited per day for each token.</td></tr>
        <tr><td>crashid</td><td>Optional. Add the article to this crash, without any check.</td></tr>
        <tr><td>hint</td><td>Optional. What you think the crash is (date, latitude, longitude), as a check on the AI. When the AI finds a date more than a day
        away, or a place more than 3 km away, the answer is status review.</td></tr>
        <tr><td>uncertain</td><td>Optional. Set to <i>create</i> to make a new crash when a crash that may be the same is found. Without it the answer is status review.</td></tr>
      </tbody>
    </table>

    <h3>Answer</h3>
    <div>For each article, in the same order: <i>status</i>, <i>message</i>, <i>crashId</i>, <i>articleId</i> and the <i>matches</i> that were found.</div>
    <table class="dataTable specFields">
      <thead><tr><th>status</th><th>description</th></tr></thead>
      <tbody>
        <tr><td>created</td><td>A new crash was made with the article.</td></tr>
        <tr><td>attached</td><td>The article was added to a crash that was already there (crashId).</td></tr>
        <tr><td>duplicate</td><td>We have the article already (articleId, crashId). Nothing was saved.</td></tr>
        <tr><td>review</td><td>A crash that may be the same exists, but it is not sure. Nothing was saved. See matches.</td></tr>
        <tr><td>error</td><td>See message. You can send the article again.</td></tr>
      </tbody>
    </table>

    <div id="spinnerResearch" class="spinnerLine"><img src="/images/spinner.svg"></div>
            
  </div>
</div>
</div>
HTML;
  }

  public static function pageNotModerator(): string {
    return <<<HTML
<div id="pageMain">
<div class="pageInner">
  <div style="text-align: center;">You are not a moderator. Log in as moderator or administrator.</div>
  <div id="spinnerLoad"><img alt="Spinner" src="/images/spinner.svg"></div>
</div>
</div>
HTML;
  }
}