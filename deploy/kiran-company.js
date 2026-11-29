function shortestTurn(degrees) {
  return ((degrees % 360 + 540) % 360) - 180;
}

for (const switcher of document.querySelectorAll('[data-switcher]')) {
  const controls = switcher.querySelector('.co-choices');
  const panels = [...switcher.querySelectorAll('[data-panel]')];
  const dial = switcher.querySelector('.co-dial i');
  const choiceLabel = switcher.querySelector('[data-choice-label]');
  const exerciseStatus = switcher.querySelector('[data-exercise-status]');

  function select(input) {
    if (dial) {
      const target = Number(input.value) * 60;
      let angle = target;
      if (switcher.hasAttribute('data-ready')) {
        // Retarget from the angle on screen if the previous turn is still in progress.
        const current = Number.parseFloat(getComputedStyle(dial).rotate);
        if (Number.isFinite(current)) angle = current + shortestTurn(target - current);
      }
      dial.style.setProperty('--dial-angle', Math.round(angle) + 'deg');
    }
    switcher.dataset.selected = input.value;
    if (choiceLabel) choiceLabel.textContent = input.nextElementSibling.textContent;
    panels.forEach((panel) => { panel.hidden = panel.dataset.panel !== input.value; });
  }

  select(controls.querySelector('input:checked'));
  switcher.dataset.ready = '';
  controls.hidden = false;
  controls.addEventListener('change', (event) => {
    switcher.setAttribute('data-motion-engaged', '');
    select(event.target);
    if (exerciseStatus) {
      exerciseStatus.textContent = panels.find((panel) => !panel.hidden).querySelector('h3').textContent;
    }
  });
}
