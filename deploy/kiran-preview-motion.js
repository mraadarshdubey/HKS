document.addEventListener('click', (event) => {
  const summary = event.target.closest('.faq-list summary, .preview-faq summary, .press-features summary');
  if (summary) summary.parentElement.setAttribute('data-motion-answered', '');
});

const motionTargets = '#journey-heading, #mission-pillars, #article-library, #framework-title, .ed-book-entry, .co-offers article, .co-platform-copy h2';
let spotlight;

function spotlightDestination(hash, focus = false) {
  spotlight?.removeAttribute('data-motion-spotlight');
  const destination = document.getElementById(hash.slice(1));
  if (!destination || !destination.matches(motionTargets + ', #framework, .co-platform-row')) return;
  const heading = destination.matches(motionTargets)
    ? destination
    : destination.querySelector('#framework-title, .co-platform-copy h2');
  if (!heading) return;

  heading.classList.add('motion-destination');
  // Flush the previous effect so clicking the same link can replay it.
  void heading.offsetWidth;
  heading.setAttribute('data-motion-spotlight', '');
  spotlight = heading;
  if (focus) {
    const focusTarget = heading.matches('h2, h3') ? heading : heading.querySelector('h2, h3');
    if (focusTarget) {
      focusTarget.tabIndex = -1;
      focusTarget.focus({ preventScroll: true });
    }
    if (destination.id === 'journey-heading') setTimelineYear(timelineYears[0]);
  }
}

document.addEventListener('click', (event) => {
  const link = event.target.closest('a[href^="#"]');
  if (!link || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  requestAnimationFrame(() => {
    if (window.location.hash === link.hash) spotlightDestination(link.hash, true);
  });
});
window.addEventListener('hashchange', () => spotlightDestination(window.location.hash));

const illustrations = document.querySelectorAll('.circuit-diagram, .launch-steps');
if (illustrations.length && 'IntersectionObserver' in window) {
  const observer = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (!entry.isIntersecting || entry.intersectionRatio < .45) continue;
      entry.target.setAttribute('data-motion-entered', '');
      observer.unobserve(entry.target);
    }
  }, { threshold: .45 });
  illustrations.forEach((illustration) => observer.observe(illustration));
}

const timelineYears = [...document.querySelectorAll('.ed-timeline li')];
let activeYear;

function setTimelineYear(year) {
  if (year === activeYear) return;
  activeYear?.removeAttribute('data-motion-current');
  year?.setAttribute('data-motion-current', '');
  activeYear = year;
}

if (timelineYears.length) {
  const timeline = timelineYears[0].closest('.ed-timeline');
  timeline.setAttribute('data-motion-tracking', '');
  let frame = 0;

  function updateTimeline() {
    frame = 0;
    const middle = window.innerHeight * .5;
    const bounds = timeline.getBoundingClientRect();
    if (bounds.bottom < middle || bounds.top > middle) return;
    const year = timelineYears.find((item) => item.getBoundingClientRect().bottom >= middle);
    setTimelineYear(year);
  }

  function queueTimelineUpdate() {
    if (!frame) frame = requestAnimationFrame(updateTimeline);
  }

  window.addEventListener('scroll', queueTimelineUpdate, { passive: true });
  window.addEventListener('resize', queueTimelineUpdate);
  queueTimelineUpdate();
}

spotlightDestination(window.location.hash);

document.querySelectorAll('a > span[aria-hidden="true"]').forEach((icon) => {
  if (icon.textContent.trim() === '↓') icon.parentElement.classList.add('motion-down-link');
});

