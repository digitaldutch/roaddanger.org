let aiModels;
let aiPrompt = null;
let aiPromptList = [];
let aiFunctions = {};
let aiTestRunning = false;
let aiTestStop = false;
let questionnaire = null;

async function initResearch(){
  spinnerLoad = document.getElementById('spinnerLoad');

  const data = await loadUserData();
  countries = data?.countries ?? [];

  initPage();

  initFilterPersons();

  const url = new URL(location.href);

  setResearchFilterFromUrl(url);

  if (url.pathname.startsWith('/research/questionnaires/setup')) {
    if (! user.admin) {showError('Not an administrator'); return;}

    await loadQuestionnaires();
  } else if (url.pathname.startsWith('/research/questionnaires/answer')) {
    if (! user.admin) {showError('Permission error: Not an administrator'); return;}

    initObserver(loadQuestionnaireAnswers);
    await loadQuestionnaireAnswers();
  } else if (url.pathname.startsWith('/research/questionnaires')) {
    const idQuestionnaire = url.searchParams.get('id');
    if (idQuestionnaire) document.getElementById('filterQuestionnaire').value = idQuestionnaire;

    loadQuestionnaireResults();
  } else if (url.pathname.startsWith('/research/ai_prompt_builder')) {

    await initAIPromptBuilder();
  } else if (url.pathname.startsWith('/research/ai_tasks')) {
    if (! user.admin) {showError('Permission error: Not a administrator'); return;}

    await initAITasks();
  } else if (url.pathname.startsWith('/statistics/year_overview')) {
    initResearch_UVA_2026(url);
  }
}

function setResearchFilterFromUrl(url) {
  const searchHealthDead = url.searchParams.get('hd');
  const searchChild = url.searchParams.get('child');
  const searchPeriod = url.searchParams.get('period');
  const searchCountry = url.searchParams.get('country');
  const searchGroup = url.searchParams.get('group');
  const searchMinArticles = url.searchParams.get('minArticles');
  const searchPersons = url.searchParams.get('persons');
  const searchNoUnilateral = url.searchParams.get('noUnilateral');

  const filterResearchDead = document.getElementById('filterResearchDead');
  const filterResearchChild = document.getElementById('filterResearchChild');
  const filterResearchPeriod = document.getElementById('filterResearchPeriod');
  const filterResearchCountry = document.getElementById('filterResearchCountry');
  const filterResearchGroup = document.getElementById('filterResearchGroup');
  const filterMinArticles = document.getElementById('filterMinArticles');
  const filterNoUnilateral = document.getElementById('filterResearchNoUnilateral');

  if (searchHealthDead && filterResearchDead) filterResearchDead.classList.add('menuButtonSelected');
  if (searchChild && filterResearchChild) filterResearchChild.classList.add('menuButtonSelected');
  if (searchPeriod && filterResearchPeriod) filterResearchPeriod.value = searchPeriod;
  if (searchCountry && filterResearchCountry) filterResearchCountry.value = searchCountry;
  if (searchGroup && filterResearchGroup) filterResearchGroup.value = searchGroup;
  if (searchMinArticles && filterMinArticles) filterMinArticles.value = searchMinArticles;

  if (searchPersons) {
    const personsCodes = searchPersons.split(',');
    setPersonsFilter(personsCodes);
  }

  if (filterResearchPeriod) {
    updateFilterPeriodCustomGUI();
  }

  if (filterNoUnilateral) {
    if (searchNoUnilateral && (searchNoUnilateral === "1")) filterNoUnilateral.classList.add('menuButtonSelected');
    else filterNoUnilateral.classList.remove('menuButtonSelected');
  }
}

function updateFilterPeriodCustomGUI() {
  const filterPeriod = document.getElementById('filterResearchPeriod');
  if (filterPeriod) {
    const period = filterPeriod.value;

    const groupPeriodCustom = document.getElementById('groupPeriodCustom');
    if (groupPeriodCustom) {
      groupPeriodCustom.style.display = period === 'custom' ? 'flex' : 'none';
    }
  }
}

async function loadQuestionnaires() {

  try {
    spinnerLoad.style.display = 'block';

    const url = '/research/ajaxResearch.php?function=loadQuestionnairesData';
    const response = await fetchFromServer(url);

    if (response.error) showError(response.error);
    else {
      tableData = [
        response.questions,
        response.questionnaires,
        [],
        response.questions,
      ];
    }
  } catch (error) {
    showError(error.message);
  } finally {
    spinnerLoad.style.display = 'none';
  }

  let html = '';
  for (const question of tableData[0]) html += getQuestionTableRow(question);
  document.getElementById('tableBodyQuestions').innerHTML += html;
  if (! selectedTableData[0]) selectFirstTableRow();

  html = '';
  for (const questionnaire of tableData[1]) html += getQuestionnaireTableRow(questionnaire);
  document.getElementById('tableBodyQuestionnaires').innerHTML += html;
  if ((tableData[1].length > 0) && (! selectedTableData[1])) selectTableRow(tableData[1][0].id, 1);
}

async function loadQuestionnaireAnswers() {
  const maxCount = 100;

  let response = null;
  let serverData = null;

  try {
    spinnerLoad.style.display = 'block';
    observerSpinner.unobserve(spinnerLoad);

    serverData = {
      count: maxCount,
      offset: articles.length,
      filter: {
        healthDead: document.getElementById('filterResearchDead').classList.contains('menuButtonSelected')? 1 : 0,
        child: document.getElementById('filterResearchChild').classList.contains('menuButtonSelected')? 1 : 0,
        noUnilateral: document.getElementById('filterResearchNoUnilateral').classList.contains('menuButtonSelected')? 1 : 0,
        persons: getPersonsFromFilter(),
        answered_by_type: document.getElementById('filterAnsweredByType').value,
      },
      sort: document.getElementById('filterSort').value,
    }

    const url = '/research/ajaxResearch.php?function=loadArticlesToAnswer';
    response = await fetchFromServer(url, serverData);

    if (response.error) {
      showError(response.error);
      return;
    }

    response.articles.forEach(article => {
      article.crash_date  = new Date(article.crash_date);
    });

    crashes.push(...response.crashes);
    articles.push(...response.articles);

    let html = '';
    for (const article of response.articles) {
      article.publishedtime = new Date(article.publishedtime);

      const crash = getCrashFromId(article.crashid);

      html += getHtmlRowAnswerQuestionnaire(article, crash);
    }

    document.getElementById('dataTableArticles').innerHTML += html;

    document.getElementById('tableWrapper').style.display = 'block';

    if (response.articles.length >= serverData.count) observerSpinner.observe(spinnerLoad);
  } catch (error) {
    showError(error.message);
  } finally {
    if (! response || ! serverData || response.articles.length < serverData.count) spinnerLoad.style.display = 'none';
  }
}

let aiBatches = [];
let aiBatchSelectedId = null;
let aiTaskModels = null;
let aiBatchCount = null;
let aiWorkerRunning = false;

async function initAITasks() {
  initObserver(loadAITasks);

  await loadAIBatches();
  updateTaskWorkerStatus();
  await loadAITasks();
}

function filterAITasks() {
  tableData[0] = [];

  document.getElementById('dataTableTasks').innerHTML = '';

  loadAITasks();
}

function selectAIBatch(batchId) {
  aiBatchSelectedId = batchId;

  document.getElementById('aiTasksTitle').textContent = batchId ? `Tasks of batch ${batchId}` : 'Tasks of all batches';
  document.getElementById('buttonAllBatches').style.display = batchId ? 'inline-flex' : 'none';

  renderAIBatches();
  filterAITasks();
}

async function loadAIBatches() {
  const response = await fetchFromServer('/research/ajaxResearch.php?function=loadAIBatches', {offset: 0, count: 100});

  if (response.error) {
    showError(response.error);
    return;
  }

  aiBatches = response.batches;
  renderAIBatches();
}

function renderAIBatches() {
  document.getElementById('dataTableBatches').innerHTML = aiBatches.map(getHtmlRowAIBatch).join('');
  document.getElementById('noBatchesFound').style.display = aiBatches.length === 0 ? 'block' : 'none';
}

function aiBatchDescription(batch) {
  let text;
  if (batch.task_type === 'crash_analysis') {
    const selections = {no_persons: 'crashes without persons', no_place: 'crashes without a place', all: 'all crashes'};
    text = 'Analyse ' + (selections[batch.selection] ?? batch.selection);
    if (batch.fill_crashes) text += ', fills crashes';
  } else {
    text = `Questionnaire ${batch.questionnaire_id} ${batch.questionnaire_title ?? ''}`;
  }

  const filter = batch.filter ?? {};
  const parts = [];
  if (filter.country && filter.country !== 'UN') parts.push(filter.country);
  if (filter.dateFrom || filter.dateTo) parts.push((filter.dateFrom || '…') + ' to ' + (filter.dateTo || '…'));
  if (filter.siteName) parts.push('source ' + filter.siteName);
  if (filter.persons && filter.persons.length) parts.push('humans filter');
  if (filter.skip_done === false) parts.push('also done before');

  return {text: text, filter: parts.join(' · ')};
}

function aiDurationText(seconds) {
  if (seconds < 90) return Math.round(seconds) + ' s';
  if (seconds < 5400) return Math.round(seconds / 60) + ' min';
  return (seconds / 3600).toFixed(1) + ' h';
}

function getHtmlRowAIBatch(batch) {
  const description = aiBatchDescription(batch);
  const total = batch.total || 0;
  const donePercent = total ? batch.completed / total * 100 : 0;
  const errorPercent = total ? batch.errors / total * 100 : 0;

  let status;
  if (batch.pending === 0) status = total ? 'Done' : 'Empty';
  else if (batch.status === 'paused') status = 'Paused';
  else {
    status = 'To do: ' + batch.pending;
    if (! aiWorkerRunning) status += '<div class="atSmall">waits for the worker</div>';
    else if (batch.avg_seconds) status += '<div class="atSmall">± ' + aiDurationText(batch.pending * batch.avg_seconds) + ' left</div>';
  }

  let buttons = '';
  if (batch.pending > 0) {
    buttons += batch.status === 'paused'
      ? `<button class="buttonTiny" onclick="aiBatchAction(${batch.id}, 'continue')">Continue</button>`
      : `<button class="buttonTiny" onclick="aiBatchAction(${batch.id}, 'pause')">Pause</button>`;
  }
  if (batch.errors > 0) buttons += `<button class="buttonTiny" onclick="aiBatchAction(${batch.id}, 'retry')">Retry errors</button>`;
  buttons += `<button class="buttonTiny" onclick="selectAIBatch(${batch.id})">Tasks</button>`;
  buttons += `<button class="buttonTiny" onclick="aiBatchAction(${batch.id}, 'delete')">Delete</button>`;

  const created = batch.created_at ? new Date(batch.created_at).toLocaleString([], {dateStyle: 'short', timeStyle: 'short'}) : '';
  const model = batch.models_used || batch.model_id || 'model of the prompt';

  return `
<tr class="${batch.id === aiBatchSelectedId ? 'atSelected' : ''}">
  <td>${batch.id}</td>
  <td class="noWrap">${created}<div class="atSmall">${escapeHtml(batch.user_name ?? '')}</div></td>
  <td>${escapeHtml(description.text)}<div class="atSmall">${escapeHtml(description.filter)}</div></td>
  <td class="atSmall">${escapeHtml(model)}</td>
  <td class="noWrap">
    <div class="atProgress"><div class="atProgressDone" style="width: ${donePercent}%;"></div><div class="atProgressError" style="left: ${donePercent}%; width: ${errorPercent}%;"></div></div>
    <div class="atSmall">${batch.completed} of ${total} done${batch.errors ? ', ' + batch.errors + ' errors' : ''}</div>
  </td>
  <td class="noWrap">$${Number(batch.cost).toFixed(3)}</td>
  <td>${status}<div>${buttons}</div></td>
</tr>`;
}

async function aiBatchAction(batchId, action) {
  const run = async () => {
    let url, data = {batch_id: batchId};
    switch (action) {
      case 'pause': url = 'setAIBatchStatus'; data.status = 'paused'; break;
      case 'continue': url = 'setAIBatchStatus'; data.status = 'active'; break;
      case 'retry': url = 'retryAIBatchErrors'; break;
      case 'delete': url = 'deleteAIBatch'; break;
    }

    const response = await fetchFromServer('/research/ajaxResearch.php?function=' + url, data);
    if (response.error) {
      showError(response.error);
      return;
    }

    if (action === 'delete' && aiBatchSelectedId === batchId) selectAIBatch(null);
    await loadAIBatches();
    if (action !== 'pause' && action !== 'continue') filterAITasks();
  }

  if (action === 'delete') confirmMessage(`Delete batch ${batchId} and its tasks? The answers and crash data that the tasks saved stay.`, run, 'Delete', true);
  else await run();
}

async function loadAITasks() {
  const maxCount = 100;

  let response = null;
  let serverData = null;
  let elNoTasks = document.getElementById('noTasksFound');
  try {
    elNoTasks.style.display = 'none';
    spinnerLoad.style.display = 'block';
    observerSpinner.unobserve(spinnerLoad);

    if (! tableData[0]) tableData[0] = [];

    serverData = {
      count: maxCount,
      offset: tableData[0].length,
      filter: {
        status: document.getElementById('filter_AI_status').value,
        batch_id: aiBatchSelectedId,
      },
    }
    const url = '/research/ajaxResearch.php?function=loadAITasks';
    response = await fetchFromServer(url, serverData);

    if (response.error) {
      showError(response.error);
      return;
    }

    tableData[0].push(...response.tasks);

    let htmlRows = '';
    for (const task of response.tasks) {
      task.processed_at = task.processed_at? new Date(task.processed_at) : null;
      task.created_at = new Date(task.created_at);

      htmlRows += getHtmlRowAITask(task);
    }

    document.getElementById('dataTableTasks').innerHTML += htmlRows;

    elNoTasks.style.display = tableData[0].length === 0? 'block' : 'none';

    if (response.tasks.length >= serverData.count) observerSpinner.observe(spinnerLoad);
  } catch (error) {
    showError(error.message);
  } finally {
    if (! response || ! serverData || (response.tasks.length < serverData.count)) spinnerLoad.style.display = 'none';
  }
}

async function updateTaskWorkerStatus(){
  const spinner = document.getElementById('spinnerTasksStatus');
  const elStatus= document.getElementById('ai_questionnaire_worker_status');
  let running = false;

  try {
    spinner.style.display = 'inline-block';

    // The tasks in the table that are not finished
    let task_ids = [];
    if (tableData[0]) task_ids = tableData[0].filter(task => task.task_status === Task_status.pending).map(task => task.id);

    const url = '/research/ajaxResearch.php?function=getTaskWorkerStatus';
    const response = await fetchFromServer(url, {task_ids: task_ids});

    let html = '';
    if (response && ! response.error) {
      running = response.running;
      aiWorkerRunning = running;
      html = response.running? 'running' : 'idle';

      if (response.running) {
        const start_dateTime = response.start_time? new Date(response.start_time) : null;

        html += ' | Started: ' + datetimeToISO(start_dateTime, true);
      } else {
        const end_time = response.end_time? new Date(response.end_time) : null;

        html += ' | Finished: ' + datetimeToISO(end_time, true);
      }

      html += ' | ' + escapeHtml(response.info ?? '');

      // Update task rows in table with new status and processed_at
      for (const taskServer of response.tasks) {
        const task = tableData[0].find(t => t.id === taskServer.id);

        if (task) {
          Object.assign(task, taskServer);
          task.processed_at = taskServer.processed_at? new Date(taskServer.processed_at) : null;

          document.getElementById('task' + task.id).outerHTML = getHtmlRowAITask(task);
        }
      }
    }

    elStatus.innerHTML = html;
    document.getElementById('aiWorkerStatus').classList.toggle('pbStatusLive', running);

    if (running || aiBatches.some(batch => batch.pending > 0 && batch.status === 'active')) await loadAIBatches();

  } finally {
    spinner.style.display = 'none';
  }

  setTimeout(updateTaskWorkerStatus, running ? 2000 : 5000);
}

function getHtmlRowAnswerQuestionnaire(article, crash) {
  let html_icons = getCrashHumansIcons(crash, false, true);
  if (crash.unilateral) html_icons += getIconUnilateral();

  html_icons = '<div style="display: flex; flex-direction: row;">' + html_icons + '</div>'
  let answered_by = answered_by_type_to_text(article.answered_by_type);
  if ((article.answered_by_type === Answered_by_type.ai) && article.ai_info) answered_by += ' - ' + article.ai_info;

  let answered_at = article.answered_at? datetimeToAge(new Date(article.answered_at)) : '';

  return `
<tr id="article${article.id}">
  <td>${article.id}</td>
  <td style="white-space: nowrap;">${article.publishedtime.toLocaleDateString()}</td>
  <td class="td300">${escapeHtml(article.title)}</td>
  <td class="noWrap">${answered_at}</td>
  <td class="noWrap">${escapeHtml(answered_by)}</td>
  <td class="td200">${html_icons}</td>
</tr>`;
}

function getHtmlRowAITask(task) {
  const htmlProcessedAt = task.processed_at ? task.processed_at.toLocaleString([], {dateStyle: 'short', timeStyle: 'medium'}) : '';

  let subject;
  if (task.task_type === 'crash_analysis') {
    subject = `Crash <a href="/${task.crash_id}" target="_blank">${task.crash_id}</a> ${escapeHtml(task.article_title ?? '')}`;
  } else {
    subject = `${task.article_id} ${escapeHtml(task.article_title ?? '')}<div class="atSmall">${task.questionnaire_id} ${escapeHtml(task.questionnaire_title ?? '')}</div>`;
  }

  let info = escapeHtml(task.info ?? '');
  info = info.replace(/\| ADDED: (.*)$/, '| <span class="atAdded">ADDED: $1</span>');

  const attempts = task.attempts > 1 ? `<div class="atSmall">${task.attempts} attempts</div>` : '';

  return `
<tr id="task${task.id}">
<td>${task.id}</td>
<td>${task.batch_id ?? ''}</td>
<td class="noWrap">${task_status_to_text(task.task_status)}${attempts}<button class="buttonTiny">Delete</button></td>
<td>${htmlProcessedAt}<div class="atSmall">${escapeHtml(task.ai_model ?? '')}</div></td>
<td>${subject}</td>
<td class="noWrap">${task.cost !== null && task.cost !== undefined ? '$' + Number(task.cost).toFixed(4) : ''}<div class="atSmall">${task.seconds !== null && task.seconds !== undefined ? task.seconds + ' s' : ''}</div></td>
<td class="atResult">${info}</td>
</tr>`;
}

async function startAITaskWorker() {
  const response = await fetchFromServer('/research/ajaxResearch.php?function=startAITaskWorker');

  if (response.error) {
    showError(response.error);
    return;
  }

  showMessage('Worker started');
}

async function stopAITaskWorker() {
  const response = await fetchFromServer('/research/ajaxResearch.php?function=stopAITaskWorker');

  if (response.error) {
    showError(response.error);
    return;
  }

  showMessage('The worker stops after the task it is doing');
}

async function showNewAIBatchForm() {
  if (! aiTaskModels) {
    const response = await fetchFromServer('/research/ajaxResearch.php?function=loadAITaskModels');
    if (response.error) {
      showError(response.error);
      return;
    }
    aiTaskModels = response;
  }

  document.getElementById('formNewAIBatch').style.display = 'flex';
  aiBatchFormChanged();
}

function aiBatchFormChanged() {
  const type = document.getElementById('batchTaskType').value;

  document.getElementById('batchSectionQuestionnaire').style.display = type === 'questionnaire' ? 'block' : 'none';
  document.getElementById('batchSectionCrashes').style.display = type === 'crash_analysis' ? 'block' : 'none';

  // The first option is the model of the prompt of this task type
  const select = document.getElementById('batchModel');
  const selected = select.value;
  const promptModel = aiTaskModels?.prompt_models[type] ?? '';
  if (select.dataset.type !== type) {
    select.innerHTML = `<option value="">Model of the prompt: ${escapeHtml(promptModel)}</option>` +
      (aiTaskModels?.models ?? []).map(model => `<option value="${escapeHtml(model.id)}">${escapeHtml(model.name)}</option>`).join('');
    select.value = (aiTaskModels?.models ?? []).some(model => model.id === selected) ? selected : '';
    select.dataset.type = type;
  }

  // The count is not valid anymore
  aiBatchCount = null;
  document.getElementById('batchCountInfo').textContent = '';
  document.getElementById('sectionAddTasks').style.display = 'none';
  document.getElementById('buttonAddTasks').style.display = 'none';
}

function getAIBatchServerData() {
  const type = document.getElementById('batchTaskType').value;

  return {
    task_type: type,
    questionnaire_id: parseInt(document.getElementById('tasksQuestionnaire').value) || null,
    selection: document.getElementById('batchSelection').value,
    skip_done: type === 'questionnaire' ? document.getElementById('batchSkipAnswered').checked : document.getElementById('batchSkipAnalysed').checked,
    fill_crashes: document.getElementById('batchFillCrashes').checked,
    model_id: document.getElementById('batchModel').value,
    filter: {
      country: document.getElementById('filterAddTasksCountry').value,
      dateFrom: document.getElementById('batchDateFrom').value,
      dateTo: document.getElementById('batchDateTo').value,
      siteName: document.getElementById('batchSiteName').value.trim(),
      persons: getPersonsFromFilter(),
    },
  };
}

async function countAIBatchItems() {
  const spinner = document.getElementById('spinnerFindTasks');

  try {
    spinner.style.display = 'block';

    const response = await fetchFromServer('/research/ajaxResearch.php?function=countAIBatchItems', getAIBatchServerData());

    if (response.error) {
      showError(response.error);
      return;
    }

    aiBatchCount = response;
    const what = document.getElementById('batchTaskType').value === 'questionnaire' ? 'articles' : 'crashes';
    document.getElementById('batchCountInfo').textContent = `${response.available.toLocaleString()} ${what} found. Model: ${response.estimate.model_id}.`;

    const elCount = document.getElementById('tasksCount');
    elCount.max = response.available;
    if (parseInt(elCount.value) > response.available) elCount.value = response.available;

    document.getElementById('sectionAddTasks').style.display = response.available > 0 ? 'block' : 'none';
    document.getElementById('buttonAddTasks').style.display = response.available > 0 ? 'flex' : 'none';
    showAIBatchEstimate();
  } finally {
    spinner.style.display = 'none';
  }
}

function showAIBatchEstimate() {
  if (! aiBatchCount) return;

  const count = Math.min(parseInt(document.getElementById('tasksCount').value) || 0, aiBatchCount.available);
  const estimate = aiBatchCount.estimate;

  let text = '';
  if (estimate.cost !== null) text += `Cost ± $${(count * estimate.cost).toFixed(count * estimate.cost < 1 ? 3 : 2)} ($${estimate.cost.toFixed(4)} per task)`;
  if (estimate.seconds) text += `, time ± ${aiDurationText(count * estimate.seconds)}`;
  if (text) text += `. Based on ${estimate.based_on}.`;
  else text = 'No estimate: the price of the model is not known.';

  document.getElementById('batchEstimate').textContent = text;
}

async function createAIBatch() {
  const data = getAIBatchServerData();
  data.count = parseInt(document.getElementById('tasksCount').value);

  if (! data.count || data.count < 1) {
    showError('Choose a number');
    return;
  }

  const what = data.task_type === 'questionnaire' ? 'articles' : 'crashes';
  const fill = data.task_type === 'crash_analysis' && data.fill_crashes ? ' Crashes without persons or place get them.' : '';

  confirmMessage(`Create a batch of ${data.count} ${what} and start the worker?${fill}`, async () => {
    const response = await fetchFromServer('/research/ajaxResearch.php?function=createAIBatch', data);

    if (response.error) {
      showError(response.error);
      return;
    }

    document.getElementById('formNewAIBatch').style.display = 'none';
    showMessage(`Batch ${response.batch_id} with ${response.tasks} tasks created`);

    await loadAIBatches();
    selectAIBatch(response.batch_id);
  });
}

function aiTaskClick() {
  const button = event.target.closest('button');
  if (button) {
    const tr = event.target.closest('tr');
    const task_id = parseInt(tr.id.replace(/\D/g, ''));

    confirmMessage(`Delete task ${task_id}?`, () => deleteAiTask(task_id));
  }
}

async function deleteAiTask(task_id) {
  const data = {
    task_id: task_id,
  }

  const url = '/research/ajaxResearch.php?function=deleteTask';

  const response = await fetchFromServer(url, data);

  if (response.error) {
    showError(response.error);
    return;
  }

  tableData[0] = tableData[0].filter(task => task.id !== task_id);

  document.getElementById('task' + task_id).remove();
  loadAIBatches();
}

function answerQuestionnairesDblClick() {
  const tr = event.target.closest('tr');
  const articleId = parseInt(tr.id.replace(/\D/g, ''));

  const article = getArticleFromId(articleId);
  showQuestionsForm(article.crashid, articleId);
}

function questionnaireResultsFilterChange() {
  updateFilterPeriodCustomGUI();

  document.getElementById('questionnaireResults').style.display = 'none';
}

function getBarSegment(widthPercentage, backgroundColor, textColor, text='', tooltip='') {
  const htmlTooltip = tooltip? ` data-tippy-content="${tooltip}"` : '';
  let label = text;

  // Hide label if too item too small to show it
  if (widthPercentage < 2) {
    label = '';
  }
  return `<div style="width: ${widthPercentage}%; background-color: ${backgroundColor}; color: ${textColor}"${htmlTooltip}><span>${label}</span></div>`;
}

function textColorFor(bg) {
  const c = d3.color(bg).rgb();
  // perceived luminance (0..255-ish)
  const L = 0.2126 * c.r + 0.7152 * c.g + 0.0722 * c.b;
  return L < 140 ? "#fff" : "#000";
}

function getBechdelBarHtml(bechdelResults, questions, group='') {
  if (! bechdelResults) return ['', '<div>No results found</div>'];

  let bechdelItems = [];
  let total = 0;
  for (let i= bechdelResults.total_questions_passed.length - 1; i >= 0 ; i--) {
    const amount = bechdelResults.total_questions_passed[i];

    total += amount;
    const segment = {passed: i, amount: amount};

    bechdelItems.push(segment);
  }

  let groupName = '';
  switch (group) {
    case 'year': groupName = bechdelResults.year; break;
    case 'month': groupName = bechdelResults.yearmonth; break;
    case 'source': groupName = bechdelResults.sitename; break;
    case 'country': groupName = bechdelResults.countryid; break;
  }

  let htmlBar = '';
  const itemColors = d3.schemeRdYlGn[bechdelItems.length].slice().reverse();

  let i = 0;
  bechdelItems.forEach(item => {
    item.amountPercentage = item.amount / total * 100;

    const colorBarSegment = itemColors[i];
    const colorText = textColorFor(colorBarSegment);

    if ((item.amount) && (total > 0)) {
      const tooltip = `Humane score: ${item.passed} of ${questions.length} • ${item.amount} articles • ${item.amountPercentage.toFixed(1)} %`;
      const bar_text = formatSI(item.amount);
      htmlBar += getBarSegment(item.amountPercentage, colorBarSegment, colorText, bar_text, tooltip);
    }

    i++;
  });

  if (! htmlBar) htmlBar = '<div></div>';
  htmlBar = `<div class="questionnaireBar" style="white-space: nowrap;" data-group="${escapeHtml(groupName)}">${htmlBar}</div>`;

  return htmlBar;
}

async function downloadQuestionnaireResults(articleFilter={}) {
  const data = {
    filter: {
      questionnaireId: parseInt(document.getElementById('filterQuestionnaire').value),
      healthDead: document.getElementById('filterResearchDead').classList.contains('menuButtonSelected')? 1 : 0,
      child: document.getElementById('filterResearchChild').classList.contains('menuButtonSelected')? 1 : 0,
      noUnilateral: document.getElementById('filterResearchNoUnilateral').classList.contains('menuButtonSelected')? 1 : 0,
      period: document.getElementById('filterResearchPeriod').value,
      country: document.getElementById('filterResearchCountry').value,
      minArticles: parseInt(document.getElementById('filterMinArticles').value),
      persons: getPersonsFromFilter(),
    },
    group: document.getElementById('filterResearchGroup').value,
    articleFilter: articleFilter,
  }

  if (! data.filter.questionnaireId) {
    throw new Error('No questionnaire selected');
  }

  if (data.filter.period === 'custom') {
    data.filter.dateFrom = document.getElementById('searchDateFrom').value;
    data.filter.dateTo = document.getElementById('searchDateTo').value;
  }

  const url = '/research/ajaxResearch.php?function=loadQuestionnaireResults';

  return fetchFromServer(url, data);
}

async function loadQuestionnaireResults() {

  const dead = document.getElementById('filterResearchDead').classList.contains('menuButtonSelected');
  const child = document.getElementById('filterResearchChild').classList.contains('menuButtonSelected');
  const noUnilateral = document.getElementById('filterResearchNoUnilateral').classList.contains('menuButtonSelected');
  const period = document.getElementById('filterResearchPeriod').value;
  const country = document.getElementById('filterResearchCountry').value;
  const group = document.getElementById('filterResearchGroup').value;
  const minArticles = document.getElementById('filterMinArticles').value;

  const searchPersons = getPersonsFromFilter();

  const url = new URL(window.location);
  if (dead) url.searchParams.set('hd', 1); else url.searchParams.delete('hd');
  if (child) url.searchParams.set('child', 1); else url.searchParams.delete('child');
  if (noUnilateral) url.searchParams.set('noUnilateral', 1); else url.searchParams.delete('noUnilateral');

  if (period) url.searchParams.set('period', period); else url.searchParams.delete('period');
  if (country) url.searchParams.set('country', country); else url.searchParams.delete('country');
  if (group) url.searchParams.set('group', group); else url.searchParams.delete('group');
  if (minArticles > 0) url.searchParams.set('minArticles', minArticles); else url.searchParams.delete('minArticles');
  if (searchPersons.length > 0) url.searchParams.set('persons', searchPersons.join()); else url.searchParams.delete('persons');

  window.history.pushState(null, null, url.toString());

  const elResults = document.getElementById('questionnaireResults');
  try {
    spinnerLoad.style.display = 'block';
    elResults.style.display = 'none';

    const group = document.getElementById('filterResearchGroup').value;

    const response = await downloadQuestionnaireResults();

    if (response.error) showError(response.error);
    else if (response.ok) {
      questionnaire = response.questionnaire;

      document.getElementById('questionnaireHeader').innerText = questionnaire.title;
      document.getElementById('questionnaireInfo').innerHTML =
        'Type: ' + questionnaireTypeToText(questionnaire.type) +
        '<br>Country: ' + questionnaire.country +
        '<br>Public: ' + (questionnaire.public? 'Yes' : 'No') +
        '<br>Active: ' + (questionnaire.active? 'Yes' : 'No');

      let htmlQuestions = '';
      let htmlTableHead = '';
      let htmlTableBody = '';
      let htmlBars = '';
      let htmlWarning = '';

      // Show Bechdel settings if bechdel questionnaire
      const bechdelElements = document.querySelectorAll('[data-bechdel-option="true"]');
      bechdelElements.forEach(element => {
        element.style.display = questionnaire.type === QuestionnaireType.bechdel? 'block' : 'none';
      });

      // ***** Standard type questionnaire *****
      if (questionnaire.type === QuestionnaireType.standard) {

        htmlTableHead = '<tr><th style="text-align: left;">Question</th><th>Yes</th><th>No</th><th>n.d.</th></tr>';
        for (const question of questionnaire.questions) {
          htmlTableBody += `<tr data-question-id="${question.question_id}"><td>${question.question_id} ${escapeHtml(question.question)}<td style="text-align: right;">${question.yes}</td><td style="text-align: right;">${question.no}</td><td style="text-align: right;">${question.not_determinable}</td></tr>`;
        }

      } else if (questionnaire.type === QuestionnaireType.bechdel) {
        // ***** Bechdel type questionnaire *****
        let i=1;
        for (const question of questionnaire.questions) {
          htmlQuestions += `<tr><td style="vertical-align: top;">Q${i}:</td><td style="font-style: italic;">${escapeHtml(question.text)}</td></tr>`;
          i += 1;
        }

        if (htmlQuestions) htmlQuestions = '<table>' + htmlQuestions + '</table>';

        // Draw Bechdel bars
        let htmlBar = '';
        if (group === 'year') {
          response.bechdelResults.sort((a, b) => b.year - a.year);

          for (const groupResults of response.bechdelResults) {
            htmlBar = getBechdelBarHtml(groupResults, questionnaire.questions, group);

            const textAverage = groupResults.average.toFixed(2);
            const textTotal = groupResults.total_articles.toString();
            const htmlBarLabel = `<div data-tippy-content="Average score: ${textAverage} Articles: ${textTotal}">${groupResults.year}</div>`;

            htmlBars += htmlBarLabel + htmlBar;
          }

        } else if (group === 'month') {
          response.bechdelResults.sort((a, b) => b.yearmonth - a.yearmonth);

          for (const groupResults of response.bechdelResults) {
            htmlBar = getBechdelBarHtml(groupResults, questionnaire.questions, group);

            const groupYear = parseInt(groupResults.yearmonth.substring(0,4));
            const groupMonth = parseInt(groupResults.yearmonth.substring(4, 6));
            const tempDate = new Date(groupYear, groupMonth-1, 1);
            const monthText = tempDate.toLocaleString('default', { month: 'short' });

            const textAverage = groupResults.average.toFixed(2);
            const textTotal = groupResults.total_articles.toString();
            const htmlBarLabel = `<div data-tippy-content="Average score: ${textAverage} Articles: ${textTotal}">${groupYear + ' ' +  monthText}</div>`;

            htmlBars += htmlBarLabel + htmlBar;
          }

        } else if (group === 'source') {
          response.bechdelResults.sort((a, b) => b.average - a.average);

          for (const groupResults of response.bechdelResults) {
            htmlBar = getBechdelBarHtml(groupResults, questionnaire.questions, group);

            const textAverage = groupResults.average.toFixed(2);
            const textTotal = groupResults.total_articles.toString();
            const htmlBarLabel = `<div data-tippy-content="Average score: ${textAverage} Articles: ${textTotal}">${escapeHtml(groupResults.sitename)}</div>`;

            htmlBars += htmlBarLabel + htmlBar;
          }

        } else if (group === 'country') {
          response.bechdelResults.sort((a, b) => b.average - a.average);

          for (const groupResults of response.bechdelResults) {
            htmlBar = getBechdelBarHtml(groupResults, questionnaire.questions, group);

            const textAverage = groupResults.average.toFixed(2);
            const textTotal = groupResults.total_articles.toString();
            const htmlBarLabel = `<div data-tippy-content="Average score: ${textAverage} Articles: ${textTotal}">${escapeHtml(groupResults.countryid)}</div>`;

            htmlBars += htmlBarLabel + htmlBar;
          }

        } else {
          if (response.bechdelResults.length > 0) {
            const textTotal = response.bechdelResults[0].total_articles.toString();

            htmlBar = getBechdelBarHtml(response.bechdelResults[0], questionnaire.questions);
            htmlBars += `<div data-tippy-content="Articles: ${textTotal}">All articles</div>` + htmlBar;
          } else {
            htmlWarning = '<div class="notice" style="width: 100%; text-align: center;">No articles found</div>';
          }

        }

        htmlTableHead = '';
      }

      document.getElementById('questionnaireBechdelIntro').style.display = htmlQuestions? 'block' : 'none';
      document.getElementById('questionnaireBechdelQuestions').innerHTML = htmlQuestions;
      document.getElementById('questionnaireBars').innerHTML = htmlBars;
      document.getElementById('questionnaireWarning').innerHTML = htmlWarning;
      document.getElementById('tableQStatsHead').innerHTML = htmlTableHead;
      document.getElementById('tableQStatsBody').innerHTML = htmlTableBody;
      document.getElementById('headerStatistics').style.display = 'none';

      tippy('[data-tippy-content]');
    }

  } catch (error) {
    showError(error.message);
  } finally {
    elResults.style.display = 'block';
    spinnerLoad.style.display = 'none';
  }

}

function exportQuestionnaire(asJSON=true) {
  confirmWarning('Download questionnaire data in JSON format?', async () => {

    const response = await downloadQuestionnaireResults();
    let output = {
      questionnaire:  response.questionnaire,
    }
    if (questionnaire.type === QuestionnaireType.standard) {
      output.questions = response.questions;
    } else {
      output.bechdelResults = response.bechdelResults;
    }

    const blob = new Blob([JSON.stringify(output, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `questionnaire_data_${questionnaire.id}.json`;
    link.click();
    URL.revokeObjectURL(url);
  });
}


function selectedAiModel() {
  const modelId = document.getElementById('aiModel').value;
  return aiModels.find(m => m.id === modelId);
}

function aiModelChange() {
  const model = selectedAiModel();
  if (! model) return;

  showStructuredOutputSection(model.structured_outputs);
}

async function loadAiPromptList() {
  const url = '/research/ajaxResearch.php?function=aiGetPromptList';
  const response = await fetchFromServer(url);

  if (response.error) {
    showError(response.error);
    return;
  }

  aiPromptList = response.queries;
  renderAiPromptList();
}

function renderAiPromptList() {
  const box = document.getElementById('aiPromptList');
  if (! aiPromptList.length) {
    box.innerHTML = '<div class="smallFont">No prompts yet</div>';
    return;
  }

  const selectedId = Number(document.getElementById('aiPromptId').value);
  const search = document.getElementById('aiPromptSearch').value.trim().toLowerCase();

  const matches = aiPromptList.filter(p => ! search ||
    `${aiPromptName(p)} ${p.user_prompt ?? ''} ${p.system_prompt ?? ''} #${p.id}`.toLowerCase().includes(search));
  // Live prompts in the order of the places on the website, the others newest first
  const placeOrder = Object.keys(aiFunctions);
  const live = matches.filter(p => p.function).sort((a, b) => placeOrder.indexOf(a.function) - placeOrder.indexOf(b.function));
  const other = matches.filter(p => ! p.function).sort((a, b) => b.id - a.id);

  function itemHtml(prompt) {
    const model = aiModels.find(m => m.id === prompt.model_id);
    const selected = Number(prompt.id) === selectedId? ' selected' : '';
    return `<div class="choiceCard${selected}" onclick="aiSelectPrompt(${Number(prompt.id)});">` +
      `<div class="choiceTitle">${escapeHtml(aiPromptName(prompt))}</div>` +
      `<div class="choiceMeta">${prompt.function? '<span class="choiceTag choiceTagLive">LIVE</span>' : ''}${escapeHtml(model? model.name.replace(/^[^:]+:\s*/, '') : prompt.model_id)}` +
      `${prompt.function? '' : ' · ' + escapeHtml(prompt.user)}</div></div>`;
  }

  let html = '';
  if (live.length) html += `<div class="choiceGroup">Live on the website</div>` + live.map(itemHtml).join('');
  if (other.length) html += `<div class="choiceGroup">Other prompts</div>` + other.map(itemHtml).join('');
  box.innerHTML = html || '<div class="smallFont">No prompts found</div>';
}

// The name of the company in front of the model name is shown subtle (Add model window): "Google: Gemini 3.5 Flash Lite"
function aiModelNameHtml(name) {
  const match = name.match(/^([^:]+:)\s*(.+)$/);
  return match? `<span class="choiceFaint">${escapeHtml(match[1])}</span> ${escapeHtml(match[2])}` : escapeHtml(name);
}

// The name of a prompt: its own title, else the name of its place on the website
function aiPromptName(prompt) {
  if (prompt.title) return prompt.title;
  if (prompt.function) return aiFunctionName(prompt.function);
  return 'Untitled';
}

function aiModelsMenuClick() {
  event.stopPropagation();

  const menu = document.getElementById('menuAiModels');
  const isOpen = menu.style.display === 'block';
  closeAllPopups();
  menu.style.display = isOpen? 'none' : 'block';
}

function showAiModelInfo() {
  const model = selectedAiModel();
  if (! model) {
    showError('No AI model selected');
    return;
  }

  document.getElementById('aiModelInfoTitle').innerText = model.name;
  const costInput = (model.cost_input * 1e6).toFixed(2);
  const costOutput = (model.cost_output * 1e6).toFixed(2);
  const row = (label, value) => `<tr><td class="popupMuted" style="padding-right: 16px;">${label}</td><td>${escapeHtml(value)}</td></tr>`;

  document.getElementById('aiModelInfoBody').innerHTML =
    `<table>` +
      row('Input', `$${costInput} per million tokens`) +
      row('Output', `$${costOutput} per million tokens`) +
      row('Context', `${model.context_length.toLocaleString()} tokens`) +
      row('Structured outputs', model.structured_outputs? 'Yes' : 'No') +
      row('Created', model.created.toLocaleDateString()) +
    `</table>` +
    `<p style="white-space: pre-wrap;">${escapeHtml(model.description || 'No description.')}</p>` +
    `<a href="${safeUrl('https://openrouter.ai/' + model.id)}" target="openrouter">Full description on openrouter.ai</a>`;
  document.getElementById('formAiModelInfo').style.display = 'flex';
}

function aiShowTab(name) {
  for (const tab of ['Prompt', 'Format', 'Live']) {
    document.getElementById('aiPane' + tab).style.display = tab === name? '' : 'none';
    document.getElementById('aiTab' + tab).classList.toggle('selected', tab === name);
  }
}

// The models of openrouter.ai in the Add model window, and the one that is selected
let aiAddModels = [];
let aiAddModelId = null;

async function showAddAiModelForm() {
  const spinner = document.getElementById('spinnerLoadAddModels');
  const filter = document.getElementById('filterAiModels');

  document.getElementById('addAiModelsBody').innerHTML = '';
  aiAddModelId = null;
  updateAddAiModelButton();
  document.getElementById('formAddAiModel').style.display = 'flex';
  filter.value = '';
  document.getElementById('filterAiStructured').checked = true;
  document.getElementById('filterAiFree').checked = false;
  document.getElementById('sortAiModels').value = 'new';
  filter.focus();

  try {
    spinner.style.display = 'flex';

    const response = await fetchFromServer('/research/ajaxResearch.php?function=aiGetAvailableModels');
    if (response.error) {
      showError(response.error);
      return;
    }

    aiAddModels = response.models;
    renderAiAddModels();
  } finally {
    spinner.style.display = 'none';
  }
}

async function updateAiModelsInfo() {
  try {
    spinnerLoad.style.display = 'block';

    const url = '/research/ajaxResearch.php?function=updateModelsDatabase';
    const response = await fetchFromServer(url);

    if (response.error) {
      showError(response.error);
      return;
    } else if (response.ok) {
      showMessage('Info for all available models successfully updated')
    }

    // Refresh GUI
    initAIPromptBuilder();

  } finally {
    spinnerLoad.style.display = 'none';
  }
}

// The models that can be chosen in the list now, in the order of the list
let aiAddVisible = [];

function renderAiAddModels() {
  const text = document.getElementById('filterAiModels').value.trim().toLowerCase();
  const onlyStructured = document.getElementById('filterAiStructured').checked;
  const onlyFree = document.getElementById('filterAiFree').checked;
  const sort = document.getElementById('sortAiModels').value;

  const isAdded = model => aiModels.some(m => m.id === model.id);
  // A router model has no fixed price: OpenRouter sends -1
  const variablePrice = model => Number(model.cost_input) < 0 || Number(model.cost_output) < 0;
  const price = model => variablePrice(model)? Infinity : Number(model.cost_input) + Number(model.cost_output);

  const models = aiAddModels.filter(m =>
    (! text || m.name.toLowerCase().includes(text) || m.id.toLowerCase().includes(text)) &&
    (! onlyStructured || m.structured_outputs) &&
    (! onlyFree || price(m) === 0));

  // Models that are added already are at the end
  models.sort((a, b) => (isAdded(a) - isAdded(b)) ||
    (sort === 'price'? (price(a) === price(b)? 0 : price(a) < price(b)? -1 : 1) : sort === 'name'? a.name.localeCompare(b.name) : new Date(b.created) - new Date(a.created)));

  aiAddVisible = models.filter(m => ! isAdded(m)).map(m => m.id);
  document.getElementById('addAiModelCount').innerText = `${models.length} of ${aiAddModels.length} models`;

  document.getElementById('addAiModelsBody').innerHTML = models.map(model => {
    const added = isAdded(model);
    const selected = model.id === aiAddModelId;

    const costInput = (model.cost_input * 1e6).toFixed(2);
    const costOutput = (model.cost_output * 1e6).toFixed(2);
    const priceText = variablePrice(model)? 'Variable' : price(model) === 0? 'Free' : `$${costInput} / $${costOutput}`;

    const parts = [];
    if (model.structured_outputs) parts.push('Structured outputs');
    parts.push(`Created ${new Date(model.created).toLocaleDateString()}`);

    const details = selected?
      `<div class="choiceDetails">${escapeHtml(model.description || '')}<br>` +
      `<a href="${safeUrl('https://openrouter.ai/' + model.id)}" target="openrouter" onclick="event.stopPropagation();">Full description on openrouter.ai</a></div>` : '';

    return `<div class="choiceCard${selected? ' selected' : ''}${added? ' disabled' : ''}" data-id="${escapeHtml(model.id)}" onclick="selectAiAddModel(this.dataset.id);">` +
      `<div class="choiceTop"><div class="choiceTitle">${aiModelNameHtml(model.name)}${added? ' <span class="choiceTag choiceTagOk">Added</span>' : ''}</div>` +
      `<div class="choicePrice" title="Price per million tokens: input / output">${priceText}</div></div>` +
      `<div class="choiceMeta">${escapeHtml(parts.join(' \u00b7 '))}</div>${details}</div>`;
  }).join('') || '<div class="smallFont" style="padding: 10px;">No models found</div>';
}

function selectAiAddModel(id, force = false) {
  // A model that is added already cannot be added again
  if (aiModels.some(m => m.id === id)) return;

  aiAddModelId = (aiAddModelId === id && ! force)? null : id;
  renderAiAddModels();
  updateAddAiModelButton();
  document.querySelector('#addAiModelsBody .choiceCard.selected')?.scrollIntoView({block: 'nearest'});
}

// Keys in the Add model window: Escape closes, the arrow keys choose a model, Enter adds the chosen model
function aiAddModelKey(event) {
  if (event.key === 'Escape') {
    closePopupForm();
    return;
  }

  // Only while the search box has the focus: in a button or the list Enter and the arrows have their own meaning
  if (event.target.id !== 'filterAiModels') return;

  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    if (! aiAddVisible.length) return;
    event.preventDefault();

    const index = aiAddVisible.indexOf(aiAddModelId);
    const next = index === -1? 0 : Math.min(Math.max(index + (event.key === 'ArrowDown'? 1 : -1), 0), aiAddVisible.length - 1);
    selectAiAddModel(aiAddVisible[next], true);
  } else if (event.key === 'Enter' && aiAddModelId) {
    event.preventDefault();
    addAiModel();
  }
}

function updateAddAiModelButton() {
  const model = aiAddModels.find(m => m.id === aiAddModelId);
  document.getElementById('addAiModelButton').disabled = ! model;
  document.getElementById('addAiModelSelected').innerText = model? model.name : '';
}

async function addAiModel() {
  const model = aiAddModels.find(m => m.id === aiAddModelId);

  if (! model) {
    showError('No AI model selected');
    return;
  }

  if (aiModels.some(m => m.id === model.id)) {
    showError('AI model is already added');
    return;
  }

  const url = '/research/ajaxResearch.php?function=selectAiModel';
  const response = await fetchFromServer(url, {model_id: model.id});

  if (response.error) showError(response.error);
  else if (response.ok) {
    location.reload();
  }
}

function showAiPromptInfo() {
  renderAiLiveBox();

  const id = document.getElementById('aiPromptId').value;
  const info = document.getElementById('promptInfo');
  const title = document.getElementById('aiTitle');
  const status = document.getElementById('aiLiveStatus');
  document.getElementById('aiSaveButton').innerText = aiPrompt && aiPrompt.function? 'Save to live' : 'Save';
  // The server does not delete a prompt that the website uses, and there is nothing to delete for a new prompt
  const deleteButton = document.getElementById('aiDeleteButton');
  deleteButton.disabled = ! aiPrompt || !! aiPrompt.function;
  deleteButton.title = ! aiPrompt? 'This prompt is not saved' :
    (aiPrompt.function? 'The website uses this prompt. Use another prompt for this place first.' : '');
  aiUpdateDirty();

  if (! id || ! aiPrompt) {
    info.innerText = 'New prompt, not saved yet';
    title.placeholder = 'Name of this prompt';
    status.className = 'pbStatus';
    status.innerText = 'Not live: only used in tests.';
    return;
  }

  info.innerText = `Prompt #${id} · ${aiPrompt.user}`;
  title.placeholder = aiPrompt.function? aiFunctionName(aiPrompt.function) : 'Name of this prompt';
  if (aiPrompt.function) {
    status.className = 'pbStatus pbStatusLive';
    status.innerText = `Live: ${aiFunctionName(aiPrompt.function)}. What you save here is used by the website immediately.`;
  } else {
    status.className = 'pbStatus';
    status.innerText = 'Not live: only used in tests.';
  }
}

function loadAiPrompt(id) {
  aiPrompt = aiPromptList.find(p => Number(p.id) === Number(id));

  if (! aiPrompt) {
    showError('No AI prompt selected');
    return;
  }

  const model = aiModels.find(m => m.id === aiPrompt.model_id);
  if (! model) {
    showError(`AI model "${aiPrompt.model_id}" is not available. Add this model or select another one.`);
  }

  document.getElementById('aiPromptId').value = aiPrompt.id;
  document.getElementById('aiModel').value = aiPrompt.model_id;
  document.getElementById('aiTitle').value = aiPrompt.title ?? '';
  document.getElementById('aiSystemPrompt').value = aiPrompt.system_prompt ?? '';
  document.getElementById('aiPrompt').value = aiPrompt.user_prompt ?? '';
  document.getElementById('aiResponseFormat').value = aiPrompt.response_format ?? '';
  document.getElementById('aiArticleId').value = aiPrompt.article_id ?? '';

  showAiPromptInfo();
  aiModelChange();
  aiCheckResponseFormat();
  renderAiPromptList();

  try {localStorage.setItem('aiLastPromptId', String(aiPrompt.id));} catch (e) {}
  // On a narrow screen the editor is below the list
  if (window.innerWidth <= 900) document.querySelector('.pbEditor').scrollIntoView({behavior: 'smooth', block: 'start'});
}

function aiRememberedPromptId() {
  try {return Number(localStorage.getItem('aiLastPromptId')) || 0;} catch (e) {return 0;}
}

async function loadAiCredits() {
  const response = await fetchFromServer('/research/ajaxResearch.php?function=aiGetCredits');
  if (! response.error) updateCreditsLeft(response.credits);
}

function aiNormalize(text) {
  return (text ?? '').replace(/\r\n/g, '\n');
}

// True when the editor differs from the saved prompt (or, for a new prompt, when something is typed)
function aiHasUnsavedChanges() {
  const value = id => aiNormalize(document.getElementById(id).value);
  const model = selectedAiModel();
  const format = model?.structured_outputs? value('aiResponseFormat') : '';

  if (! aiPrompt) return [value('aiTitle'), value('aiSystemPrompt'), value('aiPrompt'), format].some(v => v.trim() !== '');

  return (model && value('aiModel') !== aiPrompt.model_id) ||
    value('aiTitle') !== aiNormalize(aiPrompt.title) ||
    value('aiSystemPrompt') !== aiNormalize(aiPrompt.system_prompt) ||
    value('aiPrompt') !== aiNormalize(aiPrompt.user_prompt) ||
    (model?.structured_outputs && value('aiResponseFormat') !== aiNormalize(aiPrompt.response_format));
}

function aiUpdateDirty() {
  document.getElementById('aiDirty').style.display = aiHasUnsavedChanges()? '' : 'none';
}

// Ask before unsaved changes are thrown away
function aiConfirmDiscard(action) {
  if (! aiHasUnsavedChanges()) {
    action();
    return;
  }
  confirmWarning('This prompt has changes that are not saved. Discard them?', action, 'Discard changes');
}

function aiSelectPrompt(id) {
  if (aiPrompt && Number(aiPrompt.id) === Number(id)) return;
  aiConfirmDiscard(() => loadAiPrompt(id));
}

function aiNewPromptAsk() {
  aiConfirmDiscard(aiNewPrompt);
}

window.addEventListener('beforeunload', event => {
  if (document.getElementById('aiForm') && aiHasUnsavedChanges()) event.preventDefault();
});

document.addEventListener('keydown', event => {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's' && document.getElementById('aiForm')) {
    event.preventDefault();
    aiSavePrompt();
  }
});

function showStructuredOutputSection(show) {
  document.getElementById('section_structured_outputs').style.display = show? 'block' : 'none';
  document.getElementById('aiNoStructuredOutputs').style.display = show? 'none' : 'block';
  aiCheckResponseFormat();
}

async function deleteAiPrompt() {
  const id = document.getElementById('aiPromptId').value;
  const prompt = aiPromptList.find(p => Number(p.id) === Number(id));

  if (! prompt) {
    showError('This prompt is not saved');
    return;
  }

  confirmWarning(`Delete prompt?<br>Id: ${prompt.id}<br>Name: ${escapeHtml(aiPromptName(prompt))}<br>Prompt: ${escapeHtml(truncateText(prompt.user_prompt, 100))}`,
    async () => {
      const url = '/research/ajaxResearch.php?function=aiDeletePrompt';
      const response = await fetchFromServer(url, {id: prompt.id});

      if (response.error) {
        showError(response.error);
        return;
      }

      aiNewPrompt();
      await loadAiPromptList();
    }, 'Delete prompt'
  );
}

function removeAiModel() {
  const model = selectedAiModel();
  if (! model) {
    showError('No AI model selected');
    return;
  }

  confirmWarning(`Are you sure you want to remove this AI model?<br>${escapeHtml(model.name)}?`,
    async () => {

      const serverData = {
        model_id: model.id,
      };

      const url = '/research/ajaxResearch.php?function=removeAiModel';
      const response = await fetchFromServer(url, serverData);

      if (response.error) showError(response.error);
      else if (response.ok) {
        initAIPromptBuilder();
      }

    },
    `Remove model`);
}

async function initAIPromptBuilder() {
  try {
    spinnerLoad.style.display = 'block';

    const url = '/research/ajaxResearch.php?function=aiInit';
    const response = await fetchFromServer(url);

    if (response.error) {
      showError(response.error);
      return;
    }

    aiModels = response.models;
    aiFunctions = response.functions;

    let htmlSelectModels = '';
    aiModels.forEach(model => {
      model.created = new Date(model.created);

      const cost_input = (model.cost_input * 1e6).toFixed(2);
      const cost_output = (model.cost_output * 1e6).toFixed(2);
      htmlSelectModels += `<option value="${model.id}">${escapeHtml(model.name)} · $${cost_input}/$${cost_output}</option>`;
    });

    document.getElementById('aiModel').innerHTML = htmlSelectModels;
    // The style of the page (a grid) applies again
    document.getElementById('aiForm').style.display = '';

    aiModelChange();
    await loadAiPromptList();
    showAiPromptInfo();

    // Open the prompt that was open last time
    const lastId = aiRememberedPromptId();
    if (lastId && aiPromptList.some(p => Number(p.id) === lastId)) loadAiPrompt(lastId);

    // The credits come from OpenRouter, which is slow: they do not hold up the page
    loadAiCredits();
  } finally {
    spinnerLoad.style.display = 'none';
  }
}

let uvaData = null;

function initResearch_UVA_2026(url) {
  setFilterCountry(user.countryid);

  const period = url.searchParams.get('period');
  const inMenu = period && document.querySelector(`#menuYears [data-year="${CSS.escape(period)}"]`);
  setUvaYear(inMenu? period : document.getElementById('filterYear').dataset.value);

  loadResearch_UVA_2026();
}

function setUvaYear(year) {
  document.getElementById('filterYear').dataset.value = year;
  document.getElementById('filterYearName').innerText = year;
  document.querySelectorAll('#menuYears [data-year]').forEach(item => item.classList.toggle('menuSelected', item.dataset.year === year));
}

function uvaYearClick(event) {
  event.stopPropagation();

  const menu = document.getElementById('menuYears');
  const isOpen = menu.style.display === 'block';

  closeAllPopups();

  menu.style.display = isOpen? 'none' : 'block';
}

function selectUvaYear(year) {
  if (year === document.getElementById('filterYear').dataset.value) return;

  setUvaYear(year);
  loadResearch_UVA_2026();
}

// The section at the top of the screen, to show the same section of another year. Null at the start of the page.
function getUvaScrollAnchor() {
  const pageTop = document.getElementById('pageMain').getBoundingClientRect().top;
  const sections = [...document.querySelectorAll('#uvaReport .uvaSection')];
  const section = sections.findLast(section => section.getBoundingClientRect().top <= pageTop + 100);

  return section? {id: section.dataset.section, top: section.getBoundingClientRect().top} : null;
}

function restoreUvaScroll(anchor) {
  const section = anchor && document.querySelector(`#uvaReport .uvaSection[data-section="${anchor.id}"]`);
  if (! section) return;

  // The section can be shorter in this year: keep its end below the top of the screen
  const pageMain = document.getElementById('pageMain');
  const rect = section.getBoundingClientRect();
  const lowestTop = pageMain.getBoundingClientRect().top + 100 - rect.height;
  pageMain.scrollTop += rect.top - Math.max(anchor.top, lowestTop);
}

let uvaLoadCounter = 0;

async function loadResearch_UVA_2026() {
  const report = document.getElementById('uvaReport');
  const loadNumber = ++uvaLoadCounter;

  // Another year: the old report stays until the new one is there, so the page does not jump to the top
  const isReload = uvaData !== null;
  const spinner = isReload? document.getElementById('spinnerHeader') : spinnerLoad;

  try {
    spinner.style.display = 'block';
    report.classList.toggle('uvaLoading', isReload);

    const filter = {period: document.getElementById('filterYear').dataset.value};

    // Back from a crash that was opened on the map: show the map as it was
    const view = window.history.state?.uvaView;
    if (view) {
      uvaMapHidden.clear();
      view.hidden.forEach(id => uvaMapHidden.add(id));
    }

    // Set browser URL. Older links also have a questionnaire and a minimum, which are settings now.
    const url = new URL(window.location);
    url.search = '';
    url.searchParams.set('period', filter.period);
    window.history.replaceState(null, null, url.toString());
    showCountryInUrl();

    const response = await fetchFromServer('/research/ajaxResearch.php?function=getResearch_UVA_2026', {filter: filter});

    // The user changed the filter again while this was loading
    if (loadNumber !== uvaLoadCounter) return;

    if (response.user) updateLoginGUI(response.user);

    if (response.error) throw new Error(response.error);

    const anchor = isReload? getUvaScrollAnchor() : null;
    uvaData = response;
    report.innerHTML = getUvaReportHtml(response);
    tippy('#uvaReport [data-tippy-content]');
    showUvaMap(response, view);
    restoreUvaScroll(anchor);

  } catch (error) {
    if (loadNumber !== uvaLoadCounter) return;

    // Do not leave the report of the old year below the new year
    uvaData = null;
    report.innerHTML = '';
    showError(error.message);
  } finally {
    if (loadNumber === uvaLoadCounter) {
      spinner.style.display = 'none';
      report.classList.remove('uvaLoading');
    }
  }
}

let uvaMap = null;

// The tear of images/person_injured_white.svg (50 x 50)
const uvaTearPath = 'M25,45.92c-3.05,0-6.1-1.15-8.48-3.45-.01-.01-.03-.03-.04-.04-3.52-3.42-4.65-8.58-2.89-13.16L22.66,5.68c.37-.97,1.3-1.6,2.33-1.6s1.97.64,2.34,1.6l9.08,23.59c1.76,4.58.63,9.74-2.89,13.16h0c-2.39,2.32-5.46,3.49-8.53,3.49ZM19.93,38.82s.02.02.04.03c2.83,2.75,7.25,2.74,10.08,0,0,0,0,0,0,0,2.08-2.02,2.75-5.07,1.71-7.78l-6.75-17.54-6.75,17.54c-1.04,2.69-.38,5.73,1.68,7.75Z';

// The markers of the map page: a dot with a white cross (people killed) or a white tear (people injured).
// The tear is orange, not red: people killed must stand out.
// Drawn as an image, because thousands of HTML markers are too slow.
function getUvaCrashIcon(dead) {
  const size = 40;
  const canvas = document.createElement('canvas');
  canvas.width = canvas.height = size;
  const context = canvas.getContext('2d');

  context.beginPath();
  context.arc(size / 2, size / 2, size / 2 - 2, 0, 2 * Math.PI);
  context.fillStyle = dead? '#d32f2f' : '#e06c00';
  context.fill();
  context.lineWidth = 3;
  context.strokeStyle = '#ffffff';
  context.stroke();

  context.fillStyle = '#ffffff';
  if (dead) {
    context.fillRect(18, 8, 4, 24);
    context.fillRect(12, 14, 16, 4);
  } else {
    const scale = 0.62;
    context.translate(size / 2 - 25 * scale, size / 2 - 25 * scale);
    context.scale(scale, scale);
    context.fill(new Path2D(uvaTearPath));
  }

  return context.getImageData(0, 0, size, size);
}

// The categories in the legend of the map. The id is also the id of the map layer. A crash is in one category.
const uvaMapCategories = [
  {id: 'crashesDead', text: 'People killed', dotClass: 'uvaMapDotDead', icon: 'persondead_white.svg'},
  {id: 'crashesInjured', text: 'People injured', dotClass: 'uvaMapDotInjured', icon: 'person_injured_white.svg'},
  {id: 'crashes', text: 'No one killed or injured', dotClass: 'uvaMapDotOther', icon: null},
];

// Categories that are switched off in the legend. Stays the same when another year is chosen.
const uvaMapHidden = new Set();

function uvaMapCategory(crash) {
  if (Number(crash.dead) > 0) return 'crashesDead';
  return Number(crash.injured) > 0? 'crashesInjured' : 'crashes';
}

function getUvaMapLegendHtml(locations) {
  return uvaMapCategories.map(category => {
    const amount = locations.filter(crash => uvaMapCategory(crash) === category.id).length;
    const icon = category.icon? `<img src="/images/${category.icon}" alt="">` : '';
    return `<button type="button" class="uvaMapToggle" aria-pressed="${! uvaMapHidden.has(category.id)}" onclick="toggleUvaMapCategory(this, '${category.id}');"><span class="uvaMapDot ${category.dotClass}">${icon}</span>${category.text} (${amount.toLocaleString()})</button>`;
  }).join('');
}

function toggleUvaMapCategory(button, id) {
  if (uvaMapHidden.has(id)) uvaMapHidden.delete(id);
  else uvaMapHidden.add(id);

  button.setAttribute('aria-pressed', String(! uvaMapHidden.has(id)));
  closeMapPopup();
  hideMapTooltip();
  showUvaMapCategories();
}

function showUvaMapCategories() {
  for (const category of uvaMapCategories) {
    // The layers are not there yet while the map is loading
    if (uvaMap?.getLayer(category.id)) uvaMap.setLayoutProperty(category.id, 'visibility', uvaMapHidden.has(category.id)? 'none' : 'visible');
  }
}

// The crashes of one place on the map, from the server. Remembered, because the mouse passes the same dots often.
const uvaSpotCache = new Map();

function loadUvaSpot(ids) {
  const key = ids.join();
  if (! uvaSpotCache.has(key)) {
    const promise = fetchFromServer('/general/ajaxGeneral.php?function=loadMapSpot', {ids: ids}).then(response => {
      if (response.error) throw new Error(response.error);
      prepareCrashesServerData(response);
      return sortMapSpot(response.crashes.map(crash => ({crash: crash, articles: getCrashArticles(crash.id, response.articles)})));
    });
    promise.catch(() => uvaSpotCache.delete(key));
    uvaSpotCache.set(key, promise);
  }
  return uvaSpotCache.get(key);
}

// Remembers the view of the map in the browser history, for the back button
function saveUvaView() {
  const uvaView = {
    center: uvaMap.getCenter().toArray(),
    zoom: uvaMap.getZoom(),
    top: uvaMap.getContainer().getBoundingClientRect().top,
    hidden: [...uvaMapHidden],
  };
  window.history.replaceState({uvaView: uvaView}, '', window.location.href);
}

// view: see saveUvaView
function showUvaMap(response, view=null) {
  closeMapPopup();
  hideMapTooltip();

  if (uvaMap) {
    uvaMap.remove();
    uvaMap = null;
  }

  const container = document.getElementById('uvaMap');
  if (! container || (typeof mapboxgl === 'undefined')) return;

  const features = response.locations.map(crash => ({
    type: 'Feature',
    geometry: {type: 'Point', coordinates: [Number(crash.lng), Number(crash.lat)]},
    properties: {id: crash.id, date: crash.date, dead: Number(crash.dead), injured: Number(crash.injured)},
  }));

  mapboxgl.accessToken = mapboxKey;
  uvaMap = new mapboxgl.Map({
    container: container,
    style: 'mapbox://styles/mapbox/light-v11',
    center: [0, 20],
    zoom: 1,
    cooperativeGestures: true,
  });
  uvaMap.addControl(new mapboxgl.NavigationControl({showCompass: false}));

  // The links to a crash in the popup
  container.addEventListener('click', event => {
    if (event.target.closest('#mapPopup a')) saveUvaView();
  });

  // Zoom to the crashes. A few crashes far away (or with a wrong location) are left out of the view.
  if (view) {
    uvaMap.jumpTo({center: view.center, zoom: view.zoom});
    document.getElementById('pageMain').scrollBy(0, container.getBoundingClientRect().top - view.top);
  } else if (features.length > 0) {
    const percentile = (values, fraction) => values[Math.min(values.length - 1, Math.floor(fraction * values.length))];
    const lngs = features.map(feature => feature.geometry.coordinates[0]).sort((a, b) => a - b);
    const lats = features.map(feature => feature.geometry.coordinates[1]).sort((a, b) => a - b);
    const bounds = [[percentile(lngs, 0.005), percentile(lats, 0.005)], [percentile(lngs, 0.995), percentile(lats, 0.995)]];
    uvaMap.fitBounds(bounds, {padding: 20, animate: false, maxZoom: 12});
  }

  uvaMap.on('load', () => {
    uvaMap.addSource('crashes', {type: 'geojson', data: {type: 'FeatureCollection', features: features}});
    uvaMap.addLayer({
      id: 'crashes',
      type: 'circle',
      source: 'crashes',
      filter: ['all', ['==', ['get', 'dead'], 0], ['==', ['get', 'injured'], 0]],
      paint: {
        'circle-color': '#1e64c8',
        'circle-radius': ['interpolate', ['linear'], ['zoom'], 5, 2, 10, 4, 14, 7],
        'circle-opacity': 0.7,
        'circle-stroke-width': ['interpolate', ['linear'], ['zoom'], 5, 0, 10, 0.5],
        'circle-stroke-color': '#ffffff',
      },
    });

    // Crashes with people injured, and on top those with people killed
    const addIconLayer = (id, dead, filter, iconSize) => {
      uvaMap.addImage(id, getUvaCrashIcon(dead), {pixelRatio: 2});
      uvaMap.addLayer({
        id: id,
        type: 'symbol',
        source: 'crashes',
        filter: filter,
        layout: {
          'icon-image': id,
          'icon-size': ['interpolate', ['linear'], ['zoom'], ...iconSize],
          'icon-allow-overlap': true,
          'icon-ignore-placement': true,
        },
      });
    };
    addIconLayer('crashesInjured', false, ['all', ['==', ['get', 'dead'], 0], ['>', ['get', 'injured'], 0]], [2, 0.15, 6, 0.3, 8, 0.5, 10, 0.75, 14, 1]);
    addIconLayer('crashesDead', true, ['>', ['get', 'dead'], 0], [2, 0.25, 6, 0.5, 10, 0.8, 14, 1]);

    showUvaMapCategories();

    const layers = ['crashes', 'crashesInjured', 'crashesDead'];
    const map = uvaMap;

    // Crashes at exactly the same place
    const spots = new Map();
    for (const crash of response.locations) {
      const key = mapSpotKey(crash.lat, crash.lng);
      if (! spots.has(key)) spots.set(key, {crashes: [], lngLat: [Number(crash.lng), Number(crash.lat)]});
      spots.get(key).crashes.push(crash);
    }
    const spotOfCrash = new Map();
    for (const spot of spots.values()) spot.crashes.forEach(crash => spotOfCrash.set(Number(crash.id), spot));

    // Without the categories that are switched off in the legend
    const getVisibleIds = spot => spot.crashes.filter(crash => ! uvaMapHidden.has(uvaMapCategory(crash))).map(crash => crash.id);

    // The first one is the crash on top
    const getSpot = event => {
      const [feature] = map.queryRenderedFeatures(event.point, {layers: layers});
      return feature? spotOfCrash.get(Number(feature.properties.id)) : null;
    };

    let hoverSpot = null;
    let hoverTimeout = null;
    const setHoverSpot = spot => {
      if (spot === hoverSpot) return;
      hoverSpot = spot;
      clearTimeout(hoverTimeout);
      hideMapTooltip();
      map.getCanvas().style.cursor = spot? 'pointer' : '';
      if (! spot || ! deviceHasHover()) return;

      // A short wait: moving over the map must not ask the server about every dot
      hoverTimeout = setTimeout(async () => {
        try {
          const items = await loadUvaSpot(getVisibleIds(spot));
          if ((hoverSpot === spot) && (map === uvaMap) && (items.length > 0)) showMapTooltip(map, spot.lngLat, getMapSpotTooltipHtml(items));
        } catch (error) {
          console.error(error);
        }
      }, 120);
    };
    map.on('mousemove', event => setHoverSpot(getSpot(event)));
    map.on('mouseout', () => setHoverSpot(null));

    let clickCount = 0;
    map.on('click', async event => {
      const clickNumber = ++clickCount;
      const spot = getSpot(event);
      closeMapPopup();
      if (! spot) return;

      try {
        const items = await loadUvaSpot(getVisibleIds(spot));
        if ((clickNumber !== clickCount) || (map !== uvaMap)) return;

        // Stop a tooltip that is still waiting
        clearTimeout(hoverTimeout);
        showMapPopup(map, spot.lngLat, items, true);
      } catch (error) {
        showError(error.message);
      }
    });
  });
}

function uvaPercentage(amount, total) {
  return total > 0? (amount / total * 100).toFixed(1) + '%' : '';
}

function uvaSection(id, title, intro, bodyHtml) {
  const htmlIntro = intro? `<div class="uvaIntro">${intro}</div>` : '';
  return `
<section class="uvaSection" data-section="${id}">
  <div class="uvaSectionHeader">
    <h2>${title}</h2>
    <span class="button buttonGray buttonLine" onclick="downloadUvaCsv('${id}');">CSV</span>
  </div>
  ${htmlIntro}
  ${bodyHtml}
</section>`;
}

function uvaCrashTypeText(group) {
  switch (group) {
    case 'motorized_non_motorized': return 'Motorized vs non-motorized';
    case 'motorized': return 'Motorized only';
    case 'other': return 'Other';
    case 'killed': return 'People killed';
    case 'not_killed': return 'Nobody killed';
    case 'online': return 'Online';
    case 'print': return 'Print';
    default: return group;
  }
}

function uvaScoredByText(row) {
  if (row.answered_by_type === 1) return 'Human';
  return row.ai_info? `AI: ${row.ai_info}` : 'AI, model unknown';
}

function uvaScoredByTotal(response) {
  return (response.scoredBy ?? []).reduce((total, row) => total + Number(row.articles), 0);
}

function uvaTitleWords(row) {
  return row.titles > 0? row.title_words / row.titles : 0;
}

function uvaPartnerModeText(transportationMode) {
  return transportationMode === -1? 'Unilateral' : transportationModeText(transportationMode);
}

// Bars like the questionnaire results page. labelFn gives the label of a row.
function getUvaBarsHtml(results, questions, labelFn) {
  if (! results || results.length === 0) return '<div class="notice">No answered articles found</div>';

  let html = '';
  for (const row of results) {
    const tooltip = `Average score: ${row.average.toFixed(2)} • Articles: ${row.total_articles}`;
    html += `<div data-tippy-content="${tooltip}">${escapeHtml(labelFn(row))}</div>` + getBechdelBarHtml(row, questions);
  }

  return `<div class="uvaBars">${html}</div>`;
}

function getUvaScoreRows(response) {
  const total = response.bechdel.total;
  const questions = response.questionnaire.questions;
  if (! total) return [];

  const rows = [];
  for (let score = 0; score <= questions.length; score++) {
    const amount = total.total_questions_passed[score] ?? 0;
    let passedCumulative = 0;
    for (let i = score; i <= questions.length; i++) passedCumulative += total.total_questions_passed[i] ?? 0;

    rows.push({
      score: score,
      text: score === 0? 'Fails Q1' : `Passes Q1${score > 1? '–Q' + score : ''}` + (score < questions.length? `, fails Q${score + 1}` : ' (all)'),
      articles: amount,
      percentage: uvaPercentage(amount, total.total_articles),
      passesAtLeast: score === 0? '' : uvaPercentage(passedCumulative, total.total_articles),
    });
  }

  return rows;
}

function getUvaMonthLabel(row) {
  const year = parseInt(row.yearmonth.substring(0, 4));
  const month = parseInt(row.yearmonth.substring(4, 6));
  return new Date(year, month - 1, 1).toLocaleString('default', {month: 'short', year: 'numeric'});
}

function toggleUvaOutlets() {
  const more = document.getElementById('uvaOutletsMore');
  const show = more.style.display === 'none';
  more.style.display = show? '' : 'none';
  document.getElementById('uvaOutletsButton').innerText = show? 'Show fewer outlets' : `Show all ${uvaData.sources.length.toLocaleString()} outlets`;

  // The button moved up a lot: go back to the start of the list
  if (! show) document.getElementById('uvaOutlets').closest('.uvaSection').scrollIntoView();
}

function getUvaReportHtml(response) {
  const questionnaire = response.questionnaire;
  const questions = questionnaire.questions;
  const stats = response.stats;
  let html = '';

  // Header and questions
  let htmlQuestions = '';
  questions.forEach((question, i) => htmlQuestions += `<tr><td>Q${i + 1}:</td><td style="font-style: italic;">${escapeHtml(question.text)}</td></tr>`);

  const unilateralText = questionnaire.exclude_unilateral? 'Unilateral crashes are excluded.' : 'Unilateral crashes are included.';
  html += `
<div class="uvaHeader">
  <h1>${escapeHtml(response.country)} • ${escapeHtml(response.filter.period)}</h1>
  <div class="uvaIntro">Questionnaire: ${escapeHtml(questionnaire.title)}. Crashes are selected on crash date. ${unilateralText}
    The score of an article is the number of questions answered with "Yes" in sequence. It ends at the first "No".</div>
  <table class="uvaQuestions">${htmlQuestions}</table>
</div>`;

  if (Number(stats.crashes) === 0) {
    return html + `<div class="notice" style="text-align: center;">No crashes found for ${escapeHtml(response.country)} in ${escapeHtml(response.filter.period)}. Choose another year or country.</div>`;
  }

  // 1. Key figures
  const answeredPercentage = uvaPercentage(stats.articlesAnswered, stats.articles);
  const cards = [
    [stats.crashes.toLocaleString(), 'Crashes', 'crash_white.svg'],
    [Number(stats.dead).toLocaleString(), 'People killed', 'persondead_white.svg', 'statsCardIconDead'],
    [Number(stats.injured).toLocaleString(), 'People injured', 'person_injured_white.svg', 'statsCardIconInjured'],
    [Number(stats.childDead).toLocaleString(), 'Children killed', 'childdead_white.svg', 'statsCardIconDead'],
    [Number(stats.childInjured).toLocaleString(), 'Children injured', 'childinjured_white.svg', 'statsCardIconInjured'],
    [stats.articles.toLocaleString(), `Articles<br>${stats.articlesAnswered.toLocaleString()} with a score (${answeredPercentage})`, 'article_white.svg'],
  ];
  html += uvaSection('keyFigures', '1. Key figures', '', `<div class="statsCards">${getStatsCardsHtml(cards)}</div>`);

  // 2. Articles per outlet
  // No scroll box: that catches the scrolling of the page. The first outlets are shown, a button shows the others.
  const outletsShown = 15;
  const htmlSources = ['', ''];
  const maxSource = response.sources.length > 0? response.sources[0].articles : 0;
  response.sources.forEach((source, i) => {
    const width = maxSource > 0? source.articles / maxSource * 100 : 0;
    htmlSources[i < outletsShown? 0 : 1] += `<tr><td>${escapeHtml(source.sitename ?? '')}</td><td class="number">${source.articles.toLocaleString()}</td><td class="uvaBarCell"><div style="width: ${width}%;"></div></td></tr>`;
  });
  const htmlButtonOutlets = htmlSources[1]? `<div id="uvaOutletsButton" class="button buttonGray uvaMoreButton" onclick="toggleUvaOutlets();">Show all ${response.sources.length.toLocaleString()} outlets</div>` : '';
  html += uvaSection('sources', '2. Articles per outlet', `${response.sources.length} outlets.`, `
<table id="uvaOutlets" class="dataTable uvaTable"><tbody><tr><th>Outlet</th><th>Articles</th><th></th></tr>${htmlSources[0]}</tbody><tbody id="uvaOutletsMore" style="display: none;">${htmlSources[1]}</tbody></table>
${htmlButtonOutlets}`);

  // 3. Crash locations
  const crashesWithoutLocation = stats.crashes - response.locations.length;
  const locationIntro = `${response.locations.length.toLocaleString()} crashes with a location` +
    (crashesWithoutLocation > 0? `, ${crashesWithoutLocation.toLocaleString()} without.` : '.') + ' Click a dot for more about the crash. Click the legend to show or hide crashes.';
  html += uvaSection('locations', '3. Crash locations', locationIntro, `
<div id="uvaMap" class="uvaMap"></div>
<div class="uvaMapLegend">${getUvaMapLegendHtml(response.locations)}</div>`);

  // 3. People per transportation mode
  let htmlPersons = '';
  for (const row of response.persons) {
    htmlPersons += `<tr><td><div class="uvaMode"><div class="iconSmall ${transportationModeImageClassName(row.transportationmode, true)}"></div>${transportationModeText(row.transportationmode)}</div></td>
<td class="number">${Number(row.dead).toLocaleString()}</td><td class="number">${Number(row.injured).toLocaleString()}</td><td class="number">${Number(row.total).toLocaleString()}</td></tr>`;
  }
  html += uvaSection('persons', '4. People per transportation mode', '', `
<table class="dataTable uvaTable"><tr><th>Transportation mode</th><th>Killed</th><th>Injured</th><th>All people</th></tr>${htmlPersons}</table>`);

  // 4. Collision matrix
  html += uvaSection('crashPartners', '5. Collision matrix',
    'Rows: transportation mode of the people killed or injured. Columns: the other transportation modes in the crash. This does not say who is guilty.',
    '<h3>Killed</h3>' + getUvaMatrixHtml(response.crashPartners.dead) + '<h3>Injured</h3>' + getUvaMatrixHtml(response.crashPartners.injured));

  // 5. Scores
  let htmlScores = '';
  for (const row of getUvaScoreRows(response)) {
    htmlScores += `<tr><td>${row.score}</td><td>${row.text}</td><td class="number">${row.articles.toLocaleString()}</td><td class="number">${row.percentage}</td><td class="number">${row.passesAtLeast}</td></tr>`;
  }
  const total = response.bechdel.total;
  const htmlTotalBar = total? getUvaBarsHtml([total], questions, () => 'All articles') : '<div class="notice">No answered articles found</div>';
  html += uvaSection('scores', '6. Scores of the headlines', `${(total?.total_articles ?? 0).toLocaleString()} articles with a score.`, htmlTotalBar + `
<table class="dataTable uvaTable"><tr><th>Score</th><th></th><th>Articles</th><th>Share</th><th>Passes at least</th></tr>${htmlScores}</table>`);

  // 6. Per month
  const months = (response.bechdel.months ?? []).slice().sort((a, b) => a.yearmonth.localeCompare(b.yearmonth));
  html += uvaSection('months', '7. Scores per crash month', '', getUvaBarsHtml(months, questions, getUvaMonthLabel));

  // 8. Per outlet
  const outlets = (response.bechdel.outlets ?? []).slice().sort((a, b) => b.average - a.average);
  html += uvaSection('outlets', '8. Scores per outlet', `Outlets with at least ${response.filter.minArticles} articles with a score, best average score first.`,
    outlets.length > 0? getUvaBarsHtml(outlets, questions, row => row.sitename ?? '') : '<div class="notice">No outlets with enough articles</div>');

  const order = ['online', 'print', 'motorized_non_motorized', 'motorized', 'other', 'killed', 'not_killed'];
  const sortGroups = rows => (rows ?? []).slice().sort((a, b) => order.indexOf(a.group) - order.indexOf(b.group));

  // 9. Online or print
  const mediumRows = sortGroups(response.bechdel.medium);
  const wordsText = mediumRows.map(row => `${uvaCrashTypeText(row.group).toLowerCase()} ${uvaTitleWords(row).toLocaleString(undefined, {maximumFractionDigits: 1})}`).join(', ');
  html += uvaSection('medium', '9. Scores for online and print',
    'Print: articles from a newspaper archive without a link, whose outlet name is not a website (like "De Stentor"). Online: all other articles (like "De Stentor.nl").' +
    (wordsText? ` Words per headline: ${wordsText}.` : ''),
    getUvaBarsHtml(mediumRows, questions, row => uvaCrashTypeText(row.group)));

  // 10. Crash type
  html += uvaSection('crashType', '10. Scores per crash type',
    'Non-motorized: people walking, cycling or in a wheelchair. Other: only non-motorized parties, or unknown transportation modes.',
    getUvaBarsHtml(sortGroups(response.bechdel.crashType), questions, row => uvaCrashTypeText(row.group)));

  // 11. Killed or not
  html += uvaSection('crashDead', '11. Scores for crashes with and without people killed', '',
    getUvaBarsHtml(sortGroups(response.bechdel.crashDead), questions, row => uvaCrashTypeText(row.group)));

  // 12. Scored by
  html += uvaSection('scoredBy', '12. Scored by', 'Who answered question 1, as stored with each answer.', `
<table class="dataTable uvaTable">
  <tr><th>Model</th><th>Articles</th><th>Share</th></tr>
  ${(response.scoredBy ?? []).map(row => `<tr><td>${escapeHtml(uvaScoredByText(row))}</td><td class="number">${Number(row.articles).toLocaleString()}</td><td class="number">${uvaPercentage(row.articles, uvaScoredByTotal(response))}</td></tr>`).join('')}
</table>`);

  return html;
}

function getUvaMatrixColumns(matrix) {
  // Columns: all partner modes, most victims first
  const columnTotals = new Map();
  for (const row of matrix) {
    for (const partner of row.crashPartners) {
      columnTotals.set(partner.transportationMode, (columnTotals.get(partner.transportationMode) ?? 0) + partner.victims);
    }
  }
  return [...columnTotals.entries()].sort((a, b) => b[1] - a[1]).map(entry => entry[0]);
}

function getUvaMatrixHtml(matrix) {
  if (! matrix || matrix.length === 0) return '<div class="notice">No people found</div>';

  const columns = getUvaMatrixColumns(matrix);
  const maxValue = Math.max(...matrix.flatMap(row => row.crashPartners.map(partner => partner.victims)));

  let htmlHead = '<th></th>';
  for (const mode of columns) {
    const icon = mode === -1? '' : `<div class="iconSmall ${transportationModeImageClassName(mode, true)}"></div>`;
    htmlHead += `<th data-tippy-content="${uvaPartnerModeText(mode)}"><div class="uvaMatrixHead">${icon}<span>${uvaPartnerModeText(mode)}</span></div></th>`;
  }

  let htmlBody = '';
  for (const row of matrix) {
    htmlBody += `<tr><td><div class="uvaMode"><div class="iconSmall ${transportationModeImageClassName(row.transportationMode, true)}"></div>${transportationModeText(row.transportationMode)}</div></td>`;
    for (const mode of columns) {
      const value = row.crashPartners.find(partner => partner.transportationMode === mode)?.victims ?? 0;
      const alpha = maxValue > 0? (value / maxValue * 0.85).toFixed(2) : 0;
      htmlBody += `<td class="number" style="background-color: rgba(242, 183, 5, ${alpha});">${value || ''}</td>`;
    }
    htmlBody += '</tr>';
  }

  return `<div class="uvaScrollX"><table class="dataTable uvaTable uvaMatrix"><tr>${htmlHead}</tr>${htmlBody}</table></div>`;
}

function getUvaCsvRows(id) {
  const data = uvaData;
  const questions = data.questionnaire.questions;
  const bechdelRows = (rows, labelName, labelFn) => {
    const header = [labelName, 'articles', 'average_score'];
    for (let i = 0; i <= questions.length; i++) header.push(`score_${i}`);
    return [header, ...(rows ?? []).map(row => [labelFn(row), row.total_articles, row.average.toFixed(3), ...row.total_questions_passed])];
  };
  const matrixRows = (matrix, health) => {
    const rows = [];
    for (const row of matrix) {
      for (const partner of row.crashPartners) {
        rows.push([health, transportationModeText(row.transportationMode), uvaPartnerModeText(partner.transportationMode), partner.victims]);
      }
    }
    return rows;
  };

  switch (id) {
    case 'keyFigures': return [['figure', 'value'], ['crashes', data.stats.crashes], ['killed', data.stats.dead], ['injured', data.stats.injured],
      ['children_killed', data.stats.childDead], ['children_injured', data.stats.childInjured],
      ['articles', data.stats.articles], ['articles_with_score', data.stats.articlesAnswered]];
    case 'scoredBy': return [['scored_by', 'articles', 'share'],
      ...(data.scoredBy ?? []).map(row => [uvaScoredByText(row), row.articles, uvaPercentage(row.articles, uvaScoredByTotal(data))])];
    case 'sources': return [['outlet', 'articles'], ...data.sources.map(row => [row.sitename, row.articles])];
    case 'locations': return [['crash_id', 'crash_date', 'latitude', 'longitude', 'killed', 'injured'],
      ...data.locations.map(row => [row.id, row.date, row.lat, row.lng, row.dead, row.injured])];
    case 'persons': return [['transportation_mode', 'killed', 'injured', 'all_people'],
      ...data.persons.map(row => [transportationModeText(row.transportationmode), row.dead, row.injured, row.total])];
    case 'crashPartners': return [['health', 'victim_transportation_mode', 'partner_transportation_mode', 'victims'],
      ...matrixRows(data.crashPartners.dead, 'killed'), ...matrixRows(data.crashPartners.injured, 'injured')];
    case 'scores': return [['score', 'description', 'articles', 'share', 'passes_at_least'],
      ...getUvaScoreRows(data).map(row => [row.score, row.text, row.articles, row.percentage, row.passesAtLeast])];
    case 'months': return bechdelRows(data.bechdel.months, 'crash_month', row => row.yearmonth);
    case 'outlets': return bechdelRows(data.bechdel.outlets, 'outlet', row => row.sitename);
    case 'crashType': return bechdelRows(data.bechdel.crashType, 'crash_type', row => row.group);
    case 'crashDead': return bechdelRows(data.bechdel.crashDead, 'crash_type', row => row.group);
    case 'medium': return bechdelRows(data.bechdel.medium, 'medium', row => row.group)
      .map((row, i) => [...row, i === 0? 'words_per_headline' : uvaTitleWords(data.bechdel.medium.find(m => m.group === row[0])).toFixed(1)]);
    default: return [];
  }
}

function downloadUvaCsv(id) {
  if (! uvaData) return;

  const csvValue = value => {
    const text = String(value ?? '');
    return /[",\n]/.test(text)? '"' + text.replaceAll('"', '""') + '"' : text;
  };
  const csv = getUvaCsvRows(id).map(row => row.map(csvValue).join(',')).join('\n');

  const blob = new Blob([csv], {type: 'text/csv'});
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `roaddanger_${uvaData.filter.country}_${uvaData.filter.period}_q${uvaData.filter.questionnaireId}_${id}.csv`;
  link.click();
  URL.revokeObjectURL(url);
}

function getQuestionTableRow(question){
  const explanationText = question.explanation? question.explanation : '';
  return `<tr id="tr0_${question.id}" draggable="true" ondragstart="onDragRowStart(event, ${question.id})" ondrop="onDropQuestion(event, ${question.id}, 0, 'saveQuestionOrder')" ondragenter="onDragEnter(event)" ondragleave="onDragLeave(event)" ondragover="onDragOver(event)" ondragend="onDragRowQuestion(event)">
  <td>${question.id}</td>
  <td>${escapeHtml(question.text)}</td>
  <td>${escapeHtml(explanationText)}</td>
</tr>`;
}

function getQuestionnaireTableRow(questionnaire){
  const activeText = questionnaire.active? '✔' : '';
  const publicText = questionnaire.public? '✔' : '';
  const excludeUnilateralText = questionnaire.exclude_unilateral? '✔' : '';

  return `<tr id="tr1_${questionnaire.id}">
  <td>${questionnaire.id}</td>
  <td>${escapeHtml(questionnaire.title)}</td>
  <td>${questionnaireTypeToText(questionnaire.type)}</td>
  <td>${questionnaire.country_id}</td>
  <td style="text-align: center">${activeText}</td>
  <td style="text-align: center">${publicText}</td>
  <td style="text-align: center">${excludeUnilateralText}</td>
</tr>`;
}

async function saveYearOverviewSettings() {
  const response = await fetchFromServer('/research/ajaxResearch.php?function=saveYearOverviewSettings', {
    questionnaireId: parseInt(document.getElementById('yearOverviewQuestionnaire').value),
    minArticles: parseInt(document.getElementById('yearOverviewMinArticles').value),
  });

  if (response.error) showError(response.error);
  else showMessage('Year overview saved', 1);
}

function newQuestion() {
  document.getElementById('questionId').value           = null;
  document.getElementById('questionText').value         = '';
  document.getElementById('questionExplanation').value  = '';

  document.getElementById('headerQuestion').innerText   = 'New question';
  document.getElementById('formQuestion').style.display = 'flex';
  document.getElementById('questionText').focus();
}

function editQuestion() {
  document.getElementById('questionId').value           = selectedTableData[0].id;
  document.getElementById('questionText').value         = selectedTableData[0].text;
  document.getElementById('questionExplanation').value  = selectedTableData[0].explanation;

  document.getElementById('headerQuestion').innerText   = 'Edit question';
  document.getElementById('formQuestion').style.display = 'flex';
  document.getElementById('questionText').focus();
}

async function saveQuestion() {
  if (! selectedTableData[0]) {
    showError('No question selected');
    return;
  }

  const serverData = {
    id: document.getElementById('questionId').value,
    text: document.getElementById('questionText').value.trim(),
    explanation: document.getElementById('questionExplanation').value.trim(),
  };

  if (! serverData.text) {showError('Text field is empty'); return;}

  const url = '/research/ajaxResearch.php?function=saveQuestion';
  const response = await fetchFromServer(url, serverData);

  if (response.error) showError(response.error);
  else if (response.ok) {
    location.reload();
  }
}

function deleteQuestion() {
  if (! selectedTableData[0]) {
    showError('No question selected');
    return;
  }

  confirmWarning(`Delete crash question "${selectedTableData[0].id}"?<br><b>Think twice. It deletes the question and all answers!</b>`,
    async () => {
      const serverData = {
        id: selectedTableData[0].id,
      };

      const url = '/research/ajaxResearch.php?function=deleteQuestion';
      const response = await fetchFromServer(url, serverData);

      if (response.error) showError(response.error);
      else if (response.ok) {
        document.getElementById('tr0_' + serverData.id).remove();
        selectedTableData[0] = null;
        tableData[0]         = tableData[0].filter(d => d.id !== serverData.id);
        showMessage(translate('Deleted'), 1);

        selectFirstTableRow();
      }
    },
    `Delete question id ${selectedTableData[0].id} and all answers`
  );
}

function newQuestionnaire() {
  document.getElementById('questionnaireId').value = null;
  document.getElementById('questionnaireTitle').value = null;
  document.getElementById('questionnaireType').value = null;
  document.getElementById('questionnaireCountryId').value = null;
  document.getElementById('questionnaireActive').checked = false;
  document.getElementById('questionnairePublic').checked = false;
  document.getElementById('questionnaireExcludeUnilateral').checked = false;
  document.getElementById('tbodyQuestionnaireQuestions').innerHTML = '';

  document.getElementById('headerQuestionnaire').innerText   = 'New questionnaire';
  document.getElementById('formQuestionnaire').style.display = 'flex';
  document.getElementById('questionnaireTitle').focus();
}

function getQuestionnaireQuestionRow(question) {
return `<tr id="tr2_${question.id}" draggable="true" ondragstart="onDragRowStart(event, ${question.id})" ondrop="onDropQuestion(event, ${question.id}, 2)" ondragenter="onDragEnter(event)" ondragleave="onDragLeave(event)" ondragover="onDragOver(event)" ondragend="onDragRowQuestion(event)"><td>${question.id}</td><td>${escapeHtml(question.text)}</td></tr>`;
}

function editQuestionnaire() {
  document.getElementById('questionnaireId').value = selectedTableData[1].id;
  document.getElementById('questionnaireTitle').value = selectedTableData[1].title;
  document.getElementById('questionnaireType').value = selectedTableData[1].type;
  document.getElementById('questionnaireCountryId').value = selectedTableData[1].country_id;
  document.getElementById('questionnaireActive').checked = selectedTableData[1].active;
  document.getElementById('questionnairePublic').checked = selectedTableData[1].public;
  document.getElementById('questionnaireExcludeUnilateral').checked = selectedTableData[1].exclude_unilateral;

  document.getElementById('tbodyQuestionnaireQuestions').innerHTML = '';
  document.getElementById('headerQuestionnaire').innerText         = 'Edit questionnaire';
  document.getElementById('formQuestionnaire').style.display       = 'flex';
  document.getElementById('questionnaireTitle').focus();

  document.getElementById('questionnaireSpinner').style.display = 'block';

  const questionnaire = selectedTableData[1];
  let html = '';
  let questionnaireQuestions = [];
  for (const question_id of questionnaire.question_ids) {
    const question = tableData[0].find(q => q.id === question_id);
    questionnaireQuestions.push(question);

    html += getQuestionnaireQuestionRow(question);
  }

  tableData[2] = questionnaireQuestions;

  document.getElementById('tbodyQuestionnaireQuestions').innerHTML = html;
  document.getElementById('questionnaireNoneFound').style.display = html? 'none' : 'block';
  document.getElementById('questionnaireSpinner').style.display = 'none';

  if (! selectedTableData[2]) selectFirstTableRow(2);
}

async function addQuestionToQuestionnaire() {
  document.getElementById('formAddQuestion').style.display = 'flex';

  const newQuestions     = tableData[0];
  const currentQuestions = tableData[2];

  let html = '';
  for (const newQuestion of newQuestions) {
    // Leave out already selected questions
    if (currentQuestions.find(q => q.id === newQuestion.id)) continue;

    html += `<tr id="tr3_${newQuestion.id}"><td>${newQuestion.id}</td><td>${escapeHtml(newQuestion.text)}</td></tr>`;
  }

  if (html) html = `<table class="dataTable"><thead><th>Id</th><th>Question</th></thead><tbody onclick="tableDataClick(event, 3);" ondblclick="selectQuestionToQuestionnaire();">${html}</tbody></table>`;
  else      html = '<div>No questions found</div>';

  document.getElementById('addQuestionQuestions').innerHTML = html;
}

async function removeQuestionFromQuestionnaire() {
  const question = selectedTableData[2];
  if (! question) {
    showError('No question selected');
    return;
  }

  confirmWarning(`Remove question?<br><br>${question.id}: ${escapeHtml(question.text)}`, () => {
    tableData[2] = tableData[2].filter(q => q.id !== question.id);
    document.getElementById('tr2_' + question.id).remove();
    selectFirstTableRow(2);
  });
}

async function selectQuestionToQuestionnaire() {
  const newQuestion = selectedTableData[3];

  tableData[2].push(newQuestion);

  const html = getQuestionnaireQuestionRow(newQuestion);
  const div = document.getElementById('tbodyQuestionnaireQuestions');
  div.insertAdjacentHTML("beforeend", html);

  closePopupForm();
}

async function saveQuestionnaire() {
  if (! selectedTableData[1]) {
    showError('No questionnaire selected');
    return;
  }

  const questionIds = tableData[2].map(item => item.id);

  const serverData = {
    id: parseInt(document.getElementById('questionnaireId').value),
    title: document.getElementById('questionnaireTitle').value.trim(),
    type: parseInt(document.getElementById('questionnaireType').value),
    countryId: document.getElementById('questionnaireCountryId').value,
    active: document.getElementById('questionnaireActive').checked,
    public: document.getElementById('questionnairePublic').checked,
    exclude_unilateral: document.getElementById('questionnaireExcludeUnilateral').checked,
    questionIds: questionIds,
  };

  if (! serverData.title)       {showError('Title field is empty'); return;}
  if (serverData.type === null) {showError('No type selected'); return;}
  if (! serverData.countryId)   {showError('No country selected'); return;}

  const url = '/research/ajaxResearch.php?function=saveQuestionnaire';
  const response = await fetchFromServer(url, serverData);

  if (response.error) showError(response.error);
  else if (response.ok) {
    location.reload();
  }
}

function deleteQuestionnaire() {
  if (! selectedTableData[1]) {
    showError('No questionnaire selected');
    return;
  }

  confirmWarning(`Delete questionnaire ${selectedTableData[1].id} - "${escapeHtml(selectedTableData[1].title)}"?`, () => {
      confirmWarning(`To be sure I am asking one last time:<br><br>Delete questionnaire ${selectedTableData[1].id} - "${escapeHtml(selectedTableData[1].title)}"?`,
        async () => {
          const serverData = {
            id: selectedTableData[1].id,
          };

          const url = '/research/ajaxResearch.php?function=deleteQuestionnaire';
          const response = await fetchFromServer(url, serverData);

          if (response.error) showError(response.error);
          else if (response.ok) {
            document.getElementById('tr1_' + serverData.id).remove();
            selectedTableData[1] = null;
            tableData[1]         = tableData[1].filter(d => d.id !== serverData.id);
            showMessage('Questionnaire deleted', 1);

            selectFirstTableRow(1);
          }
        },
        `Yes I really want to delete this questionnaire`
      );
    },
    `Delete questionnaire id ${selectedTableData[1].id}`);
}

function onDragRowStart(event, id){
  const row = event.target;
  const dragData = {id: id, trId: row.id};
  event.dataTransfer.setData("text/plain", JSON.stringify(dragData));
  row.classList.add('dragged');

  const table = row.closest('table');
  table.classList.add('tableDragging');
}

async function saveQuestionOrder(){
  const questionIds = tableData[0].map(item => item.id);
  const url = '/research/ajaxResearch.php?function=saveQuestionsOrder';
  const response = await fetchFromServer(url, questionIds);

  if (response.error) {
    showError(response.error);
    return;
  }

  showMessage('Questions order saved', 1);
}

function onDropQuestion(event, id, tableIndex, saveFunctionName=''){
  const dragData    = JSON.parse(event.dataTransfer.getData("text/plain"));
  const sourceIndex = tableData[tableIndex].findIndex(i => i.id === dragData.id);
  const targetIndex = tableData[tableIndex].findIndex(i => i.id === id);

  tableData[tableIndex].move(sourceIndex, targetIndex);

  const insertAfter = sourceIndex < targetIndex;
  onDropRow(event, dragData.trId, insertAfter);

  if (saveFunctionName) window[saveFunctionName]();
}

function onDragRowQuestion(event) {
  const table = event.target.closest('table');
  table.classList.remove('tableDragging');
  onDragEnd(event);
}

function clickQuestionnaireResultsOption() {
  questionnaireResultsFilterChange();
  if (event.target.classList.contains('menuButtonBlack')) event.target.classList.toggle('menuButtonSelected');
}

function clickAnswerQuestionnairesFilterButton() {
  if (event.target.classList.contains('menuButtonBlack')) event.target.classList.toggle('menuButtonSelected');
}

function selectFilterAnswerQuestionnaires() {
  crashes = [];
  articles = [];

  document.getElementById('dataTableArticles').innerHTML = '';

  const dead = document.getElementById('filterResearchDead').classList.contains('menuButtonSelected');
  const child = document.getElementById('filterResearchChild').classList.contains('menuButtonSelected');
  const noUnilateral = document.getElementById('filterResearchNoUnilateral').classList.contains('menuButtonSelected');

  const searchPersons = getPersonsFromFilter();

  const url = new URL(window.location);
  if (dead) url.searchParams.set('hd', 1); else url.searchParams.delete('hd');
  if (child) url.searchParams.set('child', 1); else url.searchParams.delete('child');
  if (noUnilateral) url.searchParams.set('noUnilateral', 1); else url.searchParams.delete('noUnilateral');
  if (searchPersons.length > 0) url.searchParams.set('persons', searchPersons.join()); else url.searchParams.delete('persons');

  window.history.pushState(null, null, url.toString());

  loadQuestionnaireAnswers();
}

async function showQuestionnaireArticles(articleFilter, title) {
  document.getElementById('headerQuestionnaireArticles').innerText = title;
  document.getElementById('formQuestionnaireArticles').style.display = 'flex';
  const divResult = document.getElementById('questionnaireArticles');
  divResult.innerHTML = 'Loading...';

  const response = await downloadQuestionnaireResults(articleFilter);
  articles = response.articles;
  crashes = response.crashes;

  let html = '';
  if (questionnaire.type === QuestionnaireType.bechdel) {

    for (const article of response.articles) {
      const result = bechdelAnswerToText(article.bechdelResult.result);
      const publishedtime  = new Date(article.publishedtime);

      html += `
      <tr id="article${article.id}" onclick="showQuestionsForm(${article.crashid}, ${article.id})">
        <td>${article.crashid}</td>
        <td>${article.id}</td>
        <td>${article.bechdelResult.total_questions_passed}/${article.bechdelResult.total_questions}: ${result}</td>
        <td>${publishedtime.toLocaleDateString()}</td>
        <td>${article.countryid}</td>
        <td class="td400">${escapeHtml(article.sitename)}</td>
      </tr>`;
    }

    if (html) html = `<table class="dataTable tableWhiteHeader"><tr><th>Crash Id</th><th>Article Id</th><th>Bechdel result</th><th>Published</th><th>Country</th><th>Source</th></tr>${html}</table>`;

  } else {
    for (const article of response.articles) {
      const publishedtime= new Date(article.publishedtime);

      html += `
<tr id="article${article.id}" onclick="showQuestionsForm(${article.crashid}, ${article.id})">
  <td class="td400">${escapeHtml(article.title)}</td>
  <td>${answerToText(article.answer)}</td>
  <td>${publishedtime.toLocaleDateString()}</td>
  <td>${article.countryid}</td>
  <td>${article.crashid}</td>
  <td>${article.id}</td>
</tr>`;
    }

    if (html) html = `
<table class="dataTable tableWhiteHeader">
<tr>
  <th>Article title</th>
  <th>Answer</th>
  <th>Published</th>
  <th>Country</th>
  <th>Crash Id</th>
  <th>Article Id</th>
</tr>
  ${html}
</table>`;
  }

  divResult.innerHTML = html;
}

async function clickQuestionnaireBars() {
  const target = event.target.closest('div[data-group]');
  if (! target) return;

  const articleFilter = {
    getArticles: true,
    offset: 0,
  }

  let title = '';
  if (questionnaire.type === QuestionnaireType.bechdel) {
    const groupData = target? target.getAttribute('data-group') : '';

    const group = document.getElementById('filterResearchGroup').value;
    title = 'Articles' + (groupData? ': ' + groupData : '');

    articleFilter.group = group;
    articleFilter.groupData = groupData;
  } else {
    articleFilter.questionId = parseInt(trTarget.getAttribute('data-question-id'));
    const question = questionnaire.questions.find(q => q.question_id === articleFilter.questionId);
    title = 'Articles: ' + question.question;
  }

  showQuestionnaireArticles(articleFilter, title);
}

function onClickQuestionnaireStatisticsTable() {
  const trTarget = event.target.closest('tr');

  const group = document.getElementById('filterResearchGroup').value;

  const articleFilter = {
    getArticles: true,
    offset: 0,
  }

  let title = '';
  if (questionnaire.type === QuestionnaireType.bechdel) {
    title = group;
    articleFilter.group = group;
    articleFilter.groupData = trTarget.getAttribute('data-group');
  } else {
    articleFilter.questionId = parseInt(trTarget.getAttribute('data-question-id'));
    const question = questionnaire.questions.find(q => q.question_id === articleFilter.questionId);
    title = 'Articles Q: ' + question.question;
  }

  showQuestionnaireArticles(articleFilter, title);
}

function insertAITag(tagName) {
  const element = document.getElementById('aiPrompt');
  const tag = `[${tagName}]`
  const text = element.value;

  const start = element.selectionStart;
  const end = element.selectionEnd;
  element.value = text.slice(0, start) + tag + text.slice(end);
  element.selectionStart = element.selectionEnd = start + tag.length;
}

// The column ai_prompts.response_format is a TEXT column: it holds 65,535 bytes
const AI_RESPONSE_FORMAT_MAX_BYTES = 65535;

function aiResponseFormatBytes(text) {
  return new TextEncoder().encode(text).length;
}

function aiCheckResponseFormat() {
  const text = document.getElementById('aiResponseFormat').value.trim();
  const status = document.getElementById('aiFormatStatus');
  const dot = document.getElementById('aiFormatDot');
  if (! text) {
    status.className = 'smallFont';
    status.innerText = 'No output format. The model answers in free text.';
    dot.className = 'pbDot';
    return true;
  }

  const bytes = aiResponseFormatBytes(text);
  const length = `${bytes.toLocaleString()} of ${AI_RESPONSE_FORMAT_MAX_BYTES.toLocaleString()} bytes`;
  try {
    JSON.parse(text);
    const tooLong = bytes > AI_RESPONSE_FORMAT_MAX_BYTES;
    status.className = tooLong? 'smallFont error' : 'smallFont ok';
    status.innerText = `Valid JSON, ${length}`;
    dot.className = tooLong? 'pbDot pbDotError' : 'pbDot pbDotOk';
    return true;
  } catch (e) {
    status.className = 'smallFont error';
    status.innerText = `${e.message}, ${length}`;
    dot.className = 'pbDot pbDotError';
    return false;
  }
}

function aiCompactResponseFormat() {
  const element = document.getElementById('aiResponseFormat');
  try {
    element.value = JSON.stringify(JSON.parse(element.value));
  } catch (e) {
    showError('The output format is not valid JSON');
  }
  aiCheckResponseFormat();
}

function aiTestModeChange() {
  const mode = document.getElementById('aiTestMode').value;
  document.getElementById('aiTestCountLabel').style.display = mode === 'id'? 'none' : '';
  document.getElementById('aiTestIdLabel').style.display = mode === 'id'? '' : 'none';
}

function aiStopTest() {
  aiTestStop = true;
}

function aiMedian(values) {
  if (! values.length) return 0;
  const sorted = [...values].sort((a, b) => a - b);
  const middle = Math.floor(sorted.length / 2);
  return sorted.length % 2? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
}

function aiShowTestSummary(results, total) {
  const done = results.filter(r => r);
  const valid = done.filter(r => r.valid).length;
  const errors = done.filter(r => r.error).length;
  const cost = done.reduce((sum, r) => sum + (r.cost ?? 0), 0);
  const seconds = aiMedian(done.filter(r => r.latency_ms).map(r => r.latency_ms)) / 1000;

  let text = `${done.length} of ${total} done · ${valid} valid`;
  if (errors) text += ` · ${errors} failed`;
  if (done.length) text += ` · ${seconds.toFixed(1)} s median · ${formatCost(cost)} in total · ${formatCost(cost / done.length * 1000)} per 1000`;
  document.getElementById('aiTestSummary').innerText = text;
}

function aiRenderParsed(value) {
  if (! value || typeof value !== 'object' || Array.isArray(value)) return `<div>${escapeHtml(String(value))}</div>`;

  let html = '';

  if (Array.isArray(value.transportation_modes)) {
    const counts = {};
    value.transportation_modes.forEach(v => { counts[v.transportation_mode] = (counts[v.transportation_mode] ?? 0) + 1; });
    const seen = {};
    const lines = value.transportation_modes.map(vehicle => {
      const mode = String(vehicle.transportation_mode);
      seen[mode] = (seen[mode] ?? 0) + 1;
      const name = counts[mode] > 1? `${mode} ${seen[mode]}` : mode;
      const humans = (vehicle.humans ?? []).map(h => h.health + (h.child? ' (child)' : '')).join(', ');
      return `<b>${escapeHtml(name)}</b>: ${escapeHtml(humans || 'nobody')}`;
    });
    html += `<div><span class="pbLabel">People</span><span>${lines.join('<br><span class="pbLabel"></span>')}</span></div>`;
  }

  const location = value.location;
  if (location && typeof location === 'object') {
    const text = location.geocoder_prompt || location.description || '';
    let map = '';
    const latitude = Number(location.coordinates?.latitude);
    const longitude = Number(location.coordinates?.longitude);
    if (location.coordinates && isFinite(latitude) && isFinite(longitude)) {
      map = ` (AI coordinates <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=15/${latitude}/${longitude}">map</a>)`;
    }
    html += `<div><span class="pbLabel">Place</span>${escapeHtml(text)}${map}</div>`;
  }

  for (const [key, item] of Object.entries(value)) {
    if (key === 'transportation_modes' || key === 'location') continue;
    html += `<div><span class="pbLabel">${escapeHtml(key)}</span>${escapeHtml(typeof item === 'object'? JSON.stringify(item) : String(item))}</div>`;
  }

  return html;
}

function aiCreateResultCard(article) {
  const card = document.createElement('div');
  card.className = 'pbCard';
  card.innerHTML =
    `<div class="pbCardTitle"><span class="link" onclick="viewCrashInTab(${Number(article.crashid)});">${escapeHtml(article.title)}</span> ` +
    `<span class="pbCardMeta">#${Number(article.id)} · ${escapeHtml(article.date ?? '')}</span></div>` +
    `<div class="pbBody smallFont">Waiting...</div>` +
    `<details class="pbArticleDetails"><summary>Article text</summary><div class="pbArticle">Loading...</div></details>`;

  // The text of the article is only loaded when somebody opens it
  card.querySelector('.pbArticleDetails').addEventListener('toggle', async (event) => {
    const details = event.target;
    if (! details.open || details.dataset.loaded) return;
    details.dataset.loaded = '1';

    const response = await fetchFromServer('/research/ajaxResearch.php?function=loadArticle', {id: article.id});
    details.querySelector('.pbArticle').innerText = response.error? response.error : response.article.text;
  });

  return card;
}

function aiFillResultCard(card, result) {
  let chips = '';
  if (result.error) {
    chips = `<span class="pbChip pbChipError">failed</span>`;
  } else {
    chips += result.valid? `<span class="pbChip pbChipOk">valid JSON</span>` : `<span class="pbChip">text</span>`;
    if (result.invalidFormat) chips += `<span class="pbChip pbChipError">not as the output format</span>`;
    chips += `<span class="pbChip">${(result.latency_ms / 1000).toFixed(1)} s</span>`;
    if (result.cost !== null && result.cost !== undefined) chips += `<span class="pbChip">${formatCost(result.cost)}</span>`;
    chips += `<span class="pbChip">${Number(result.tokens_prompt)} → ${Number(result.tokens_completion)} tokens</span>`;
    chips += `<span class="pbChip link" onclick="showFullGenerationInfo('${escapeHtml(result.id)}');">all info</span>`;
  }

  let body = `<div class="pbChips">${chips}</div>`;
  if (result.error) {
    body += `<div>${escapeHtml(result.error)}</div>`;
  } else {
    body += `<div class="pbParsed">${aiRenderParsed(result.valid? result.parsed : result.response)}</div>` +
      `<details><summary>Raw response</summary><pre>${escapeHtml(result.response)}</pre></details>`;
  }

  const element = card.querySelector('.pbBody');
  element.className = 'pbBody';
  element.innerHTML = body;
}

async function aiRunTestOne(article, data) {
  const result = {};
  const serverResponse = await fetchFromServer('/research/ajaxResearch.php?function=aiRunPrompt', {...data, articleId: article.id});

  if (serverResponse.error) {
    result.error = serverResponse.error;
    return result;
  }

  Object.assign(result, serverResponse);
  try {
    result.parsed = JSON.parse(serverResponse.response);
    result.valid = true;
  } catch (e) {
    result.valid = false;
  }

  // With an output format: do the top level fields that are required come back?
  if (result.valid && data.responseFormat) {
    const schema = JSON.parse(data.responseFormat)?.json_schema?.schema;
    const required = schema?.required ?? [];
    result.invalidFormat = required.some(field => ! (field in result.parsed));
  }

  return result;
}

async function aiRunTest() {
  if (aiTestRunning) return;

  const model = selectedAiModel();
  if (! model) {showError('No model selected'); return;}

  const data = {
    model: model.id,
    userPrompt: document.getElementById('aiPrompt').value,
    systemPrompt: document.getElementById('aiSystemPrompt').value,
    responseFormat: model.structured_outputs? document.getElementById('aiResponseFormat').value.trim() : '',
  };

  if (data.userPrompt.length < 1) {showError('User prompt is empty'); return;}
  if (! aiCheckResponseFormat()) {showError('The output format is not valid JSON'); return;}

  const mode = document.getElementById('aiTestMode').value;
  const results = document.getElementById('aiTestResults');
  let articles;

  aiTestRunning = true;
  aiTestStop = false;
  document.getElementById('aiRunButton').style.display = 'none';
  document.getElementById('aiStopButton').style.display = '';

  try {
    if (mode === 'id') {
      const id = document.getElementById('aiTestArticleId').value.trim();
      if (! /^\d+$/.test(id)) {showError('Enter an article ID'); return;}

      document.getElementById('aiArticleId').value = id;
      const response = await fetchFromServer('/research/ajaxResearch.php?function=loadArticle', {id: id});
      if (response.error) {showError(response.error); return;}
      articles = [response.article];
    } else {
      const response = await fetchFromServer('/research/ajaxResearch.php?function=aiFindTestArticles',
        {mode: mode, count: document.getElementById('aiTestCount').value});
      if (response.error) {showError(response.error); return;}
      articles = response.articles;
    }

    if (! articles.length) {showError('No articles found'); return;}

    results.innerHTML = '';
    const cards = articles.map(article => {
      const card = aiCreateResultCard(article);
      results.appendChild(card);
      return card;
    });

    const outcomes = new Array(articles.length).fill(null);
    aiShowTestSummary(outcomes, articles.length);

    let next = 0;
    // A few at the same time: much faster, and not so many that the AI service limits us
    const worker = async () => {
      while (! aiTestStop) {
        const i = next++;
        if (i >= articles.length) return;

        let outcome;
        try {
          outcome = await aiRunTestOne(articles[i], data);
        } catch (e) {
          outcome = {error: e.message};
        }
        outcomes[i] = outcome;
        aiFillResultCard(cards[i], outcome);
        aiShowTestSummary(outcomes, articles.length);
      }
    };
    await Promise.all([worker(), worker(), worker()]);

    // The cards of articles that were not run because of Stop
    cards.forEach((card, i) => { if (! outcomes[i]) card.querySelector('.pbBody').innerText = 'Not run'; });

    const credits = await fetchFromServer('/research/ajaxResearch.php?function=aiGetCredits');
    if (! credits.error) updateCreditsLeft(credits.credits);

  } finally {
    aiTestRunning = false;
    document.getElementById('aiRunButton').style.display = '';
    document.getElementById('aiStopButton').style.display = 'none';
  }
}

function aiNewPrompt() {
  aiPrompt = null;

  document.getElementById('aiPromptId').value = '';
  document.getElementById('aiTitle').value = '';
  document.getElementById('aiPrompt').value = '';
  document.getElementById('aiSystemPrompt').value = '';
  document.getElementById('aiResponseFormat').value = '';
  document.getElementById('aiArticleId').value = '';

  showAiPromptInfo();
  aiCheckResponseFormat();
  renderAiPromptList();
}

async function aiSavePrompt() {

  async function savePrompt() {
    const model = selectedAiModel();
    if (! model) {showError('No model selected'); return;}

    const data = {
      id: document.getElementById('aiPromptId').value,
      modelId: document.getElementById('aiModel').value,
      title: document.getElementById('aiTitle').value,
      userPrompt: document.getElementById('aiPrompt').value,
      systemPrompt: document.getElementById('aiSystemPrompt').value,
      responseFormat: model.structured_outputs? document.getElementById('aiResponseFormat').value : '',
      articleId: document.getElementById('aiArticleId').value,
    }

    if (data.userPrompt.length < 1) {showError('User prompt is empty'); return;}
    if (data.responseFormat && ! aiCheckResponseFormat()) {showError('The output format is not valid JSON'); return;}
    if (aiResponseFormatBytes(data.responseFormat) > AI_RESPONSE_FORMAT_MAX_BYTES) {showError('The output format is longer than 65,535 bytes. The database cannot hold that.'); return;}

    const url = '/research/ajaxResearch.php?function=aiSavePrompt';
    const response = await fetchFromServer(url, data);

    if (response.error) {
      showError(response.error);
      return;
    }

    showMessage('Prompt saved');
    if (! data.id) {
      data.id = response.id;
      document.getElementById('aiPromptId').value = data.id;
    }

    // Refresh the list. The saved prompt is the loaded prompt from now on.
    await loadAiPromptList();
    aiPrompt = aiPromptList.find(p => Number(p.id) === Number(data.id)) ?? null;
    showAiPromptInfo();
    renderAiPromptList();
  }

  if (aiPrompt && aiPrompt.function) {
    confirmWarning(`This prompt is actively used on this website.<br><br>Used for: ${escapeHtml(aiFunctionName(aiPrompt.function))}<br><br>Are you really, really sure you want to overwrite it?`,
      savePrompt,
      `Yes overwrite`
    );
  } else savePrompt();

}

function aiFunctionName(fn) {
  return aiFunctions[fn]?.name ?? fn;
}

function renderAiLiveBox() {
  const box = document.getElementById('aiLiveBox');

  if (! document.getElementById('aiPromptId').value || ! aiPrompt) {
    box.innerHTML = `<div class="pbLiveTitle">Live website</div><div class="pbLiveText">Save the prompt first. Then you can use it on the live website.</div>`;
    return;
  }

  if (aiPrompt.function) {
    const description = aiFunctions[aiPrompt.function]?.description ?? '';
    box.innerHTML = `<div class="pbLiveTitle">${escapeHtml(aiFunctionName(aiPrompt.function))}</div>` +
      `<div class="pbLiveText">${escapeHtml(description)}</div>`;
    return;
  }

  box.innerHTML = `<div class="pbLiveTitle">Live website</div>` +
    `<div class="pbLiveText">The website does not use this prompt. It is only used in tests.</div>` +
    `<button class="pbBtn" onclick="showUseOnLiveForm();">Use on live website...</button>`;
}

function showUseOnLiveForm() {
  if (! aiPrompt || aiPrompt.function) return;

  // Only the saved prompt can go live
  const saved = aiPrompt;
  if (aiHasUnsavedChanges()) {
    showError('This prompt has changes that are not saved. Only the saved prompt can go live. Save it first.');
    return;
  }

  document.getElementById('useOnLivePlaces').innerHTML = Object.entries(aiFunctions).map(([key, place]) => {
    const current = aiPromptList.find(p => p.function === key);
    const currentModel = current? aiModels.find(m => m.id === current.model_id) : null;
    const now = current? `Now: prompt #${Number(current.id)}, ${escapeHtml(currentModel? currentModel.name : current.model_id)}` : 'Now: no prompt';
    const planned = place.planned? ' (planned)' : '';
    return `<label class="choiceCard choiceRadio"><input type="radio" name="useOnLivePlace" value="${escapeHtml(key)}" onchange="aiUseOnLiveSelected();">` +
      `<span><b>${escapeHtml(place.name)}</b>${planned}<br><span class="smallFont">${escapeHtml(place.description)}<br>${now}</span></span></label>`;
  }).join('');

  document.getElementById('useOnLiveInfo').style.display = 'none';
  document.getElementById('formUseOnLive').style.display = 'flex';
}

function aiUseOnLiveSelected() {
  const key = document.querySelector('input[name="useOnLivePlace"]:checked')?.value;
  const current = aiPromptList.find(p => p.function === key);

  let text = current?
    `This replaces prompt #${current.id}. It stays in the list, but the website no longer uses it.` :
    'The website has no prompt for this place now.';
  if (aiFunctions[key]?.planned) text += ' The website does not use this place yet.';

  const info = document.getElementById('useOnLiveInfo');
  info.innerText = text;
  info.style.display = 'block';
}

async function aiUseOnLive() {
  const key = document.querySelector('input[name="useOnLivePlace"]:checked')?.value;
  if (! key) {
    showError('Choose a place on the website');
    return;
  }

  const id = aiPrompt.id;
  const response = await fetchFromServer('/research/ajaxResearch.php?function=aiUseOnLive', {promptId: id, function: key});
  if (response.error) {
    showError(response.error);
    return;
  }

  closePopupForm();
  showMessage(`Prompt #${id} is now used on the live website: ${escapeHtml(aiFunctionName(key))}`);

  await loadAiPromptList();
  aiPrompt = aiPromptList.find(p => Number(p.id) === Number(id)) ?? null;
  showAiPromptInfo();
  renderAiPromptList();
}

function aiSaveCopyPrompt() {
  // A copy is a new prompt. It is not used by the website: a place on the website has one prompt.
  const titleElement = document.getElementById('aiTitle');
  const name = titleElement.value.trim() || (aiPrompt? aiPromptName(aiPrompt) : '');
  titleElement.value = name? `${name} (copy)`.slice(0, 80) : '';

  aiPrompt = null;
  document.getElementById('aiPromptId').value = null;
  aiSavePrompt();
}

function updateCreditsLeft(creditsLeft) {
  document.getElementById('aiInfo').innerHTML = `Openrouter.ai credits left: €${creditsLeft.toFixed(6)}`;
}

function formatCost(cost) {
  if (cost < 0.00001) {
    return `$${cost.toFixed(8)}`; // e.g., $0.00000165
  } else if (cost < 0.0001) {
    return `$${cost.toFixed(7)}`;
  } else if (cost < 0.001) {
    return `$${cost.toFixed(6)}`;
  } else if (cost < 0.01) {
    return `$${cost.toFixed(5)}`;
  } else {
    return `$${cost.toFixed(4)}`; // Round bigger values
  }
}
async function showFullGenerationInfo(generationId) {
  const spinner = document.getElementById('spinnerLoad');
  try {
    spinner.style.display = 'block';

    const url = '/research/ajaxResearch.php?function=aiGetGenerationInfo';
    const response = await fetchFromServer(url, {id: generationId});
    
    if (response.error) {
      showError(response.error);
      return;
    }

    const generationsHtml = `
      <table class="dataTable ">
        <tr><th>Property</th><th>Value</th></tr>
        ${Object.entries(response.generation).map(([key, value]) => `
          <tr>
            <td>${key}</td>
            <td>${value}</td>
          </tr>
        `).join('')}
      </table>`;
    
    showMessage(generationsHtml, 60);

  } finally {
    spinner.style.display = 'none';
  }
}
