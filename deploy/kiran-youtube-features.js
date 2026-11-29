const stories = document.querySelector('.youtube-story-list');
const controls = document.querySelector('.youtube-story-controls');
const [previous, next] = controls.querySelectorAll('button');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function updateStoryControls() {
  const end = stories.scrollWidth - stories.clientWidth;
  controls.hidden = end < 2;
  previous.setAttribute('aria-disabled', String(stories.scrollLeft < 2));
  next.setAttribute('aria-disabled', String(stories.scrollLeft >= end - 2));
}

function scrollStories(direction, button) {
  if (button.getAttribute('aria-disabled') === 'true') return;
  const [first, second] = stories.children;
  const step = second.offsetLeft - first.offsetLeft;
  stories.scrollBy({ left: step * direction, behavior: reduceMotion.matches ? 'instant' : 'smooth' });
}

previous.addEventListener('click', () => scrollStories(-1, previous));
next.addEventListener('click', () => scrollStories(1, next));
stories.addEventListener('scroll', updateStoryControls, { passive: true });
window.addEventListener('resize', updateStoryControls);
updateStoryControls();

