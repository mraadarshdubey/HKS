const inquiry = document.querySelector('#preview-inquiry');

function fadePreviewFeedback(element, previous, duration, opacity) {
  previous?.cancel();
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !element.animate) return;
  return element.animate([{ opacity }, { opacity: 1 }], { duration, easing: 'cubic-bezier(.23, 1, .32, 1)' });
}

if (inquiry) {
  const topic = new URLSearchParams(window.location.search).get('topic')?.trim().slice(0, 120);
  if (topic) {
    const topicLabel = document.querySelector('#inquiry-topic');
    topicLabel.textContent = 'Inquiry about ' + topic;
    topicLabel.hidden = false;
  }

  inquiry.addEventListener('invalid', (event) => {
    const field = event.target;
    const id = 'inquiry-error-' + field.name;
    let message = document.getElementById(id);
    if (!message) {
      message = document.createElement('span');
      message.id = id;
      message.className = 'motion-field-error';
      field.insertAdjacentElement('afterend', message);
    }
    message.textContent = field.validationMessage;
    message.hidden = false;
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', id);
  }, true);

  inquiry.addEventListener('input', (event) => {
    const field = event.target;
    if (field.getAttribute('aria-invalid') !== 'true') return;
    const message = document.getElementById(field.getAttribute('aria-describedby'));
    message.textContent = field.validationMessage;
    message.hidden = field.validity.valid;
    if (field.validity.valid) {
      field.removeAttribute('aria-invalid');
      field.removeAttribute('aria-describedby');
    }
  });

  inquiry.addEventListener('submit', (event) => {
    event.preventDefault();
    const fields = new FormData(inquiry);
    const lines = [
      ['Name', fields.get('name')],
      ['Email', fields.get('email')],
      ['WhatsApp', fields.get('phone')],
      ['Institute', fields.get('institute')],
      ['Monthly revenue', fields.get('revenue')]
    ].filter(([, value]) => value).map(([label, value]) => label + ': ' + value);
    const subject = topic || 'Coaching institute inquiry';
    const body = lines.join('\r\n') + '\r\n\r\n' + fields.get('message');
    window.location.href = inquiry.action + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
  });
}

const copyButton = document.querySelector('#copy-bio');
const articleFilter = document.querySelector('#preview-article-filter');
const funnel = document.querySelector('[data-funnel]');

if (funnel) {
  const controls = funnel.querySelector('.funnel-controls');
  const steps = [...controls.querySelectorAll('[data-funnel-step]')];
  const shapes = [...funnel.querySelectorAll('[data-funnel-shape]')];
  const panels = [...funnel.querySelectorAll('[data-funnel-panel]')];

  function showFunnelStage(stage) {
    funnel.dataset.stage = stage;
    steps.forEach((step) => {
      step.setAttribute('aria-pressed', String(step.dataset.funnelStep === stage));
    });
    shapes.forEach((shape) => { shape.toggleAttribute('data-active', shape.dataset.funnelShape === stage); });
    panels.forEach((panel) => { panel.hidden = panel.dataset.funnelPanel !== stage; });
  }

  showFunnelStage(funnel.dataset.stage);
  controls.hidden = false;
  controls.addEventListener('click', (event) => {
    const step = event.target.closest('[data-funnel-step]');
    if (step) showFunnelStage(step.dataset.funnelStep);
  });
}

if (articleFilter) {
  const articles = document.querySelectorAll('[data-article-topic]');
  const topicButtons = document.querySelector('.launch-topic-buttons');
  const topics = [...(topicButtons?.querySelectorAll('input') ?? [])];
  const index = document.querySelector('.ed-reading-index');
  const status = document.querySelector('#article-filter-status');
  let resultFade;

  function filterArticles(topic, announce = false) {
    articleFilter.value = topic;
    topics.forEach((input) => { input.checked = input.value === topic; });
    articles.forEach((article) => {
      article.hidden = topic !== '' && article.dataset.articleTopic !== topic;
    });
    if (announce && index && status) {
      const count = index.querySelectorAll('article:not([hidden])').length;
      status.textContent = count === 1 ? '1 article shown.' : count + ' articles shown.';
      resultFade = fadePreviewFeedback(index, resultFade, 140, .82);
    }
  }

  articleFilter.closest('label').hidden = false;
  articleFilter.addEventListener('change', () => filterArticles(articleFilter.value, true));
  if (topicButtons) {
    topicButtons.hidden = false;
    topicButtons.addEventListener('change', (event) => filterArticles(event.target.value, true));
  }
  filterArticles(articleFilter.value);
}

if (copyButton) {
  const bio = document.querySelector('#press-bio');
  const status = document.querySelector('#copy-status');
  let copyFade;

  copyButton.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(bio.innerText.trim());
      status.textContent = 'Bio copied.';
    } catch {
      const range = document.createRange();
      range.selectNodeContents(bio);
      const selection = window.getSelection();
      selection.removeAllRanges();
      selection.addRange(range);
      status.textContent = 'Bio selected. Press Ctrl+C or Command+C to copy.';
    }
    copyFade = fadePreviewFeedback(status, copyFade, 160, .7);
  });

  const showFeature = (hash, focus = false) => {
    const target = document.getElementById(hash.slice(1));
    if (!(target instanceof HTMLDetailsElement) || !target.closest('.press-features')) return;
    if (focus) target.setAttribute('data-motion-answered', '');
    target.open = true;
    if (focus) target.querySelector('summary').focus({preventScroll: true});
    target.scrollIntoView({block: 'start'});
  };

  document.querySelector('.press-mentions').addEventListener('click', (event) => {
    const link = event.target.closest('a[href^="#feature-"]');
    if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (link.hash !== window.location.hash) history.pushState(null, '', link.hash);
    showFeature(link.hash, true);
  });
  window.addEventListener('hashchange', () => showFeature(window.location.hash));
  showFeature(window.location.hash);
}
