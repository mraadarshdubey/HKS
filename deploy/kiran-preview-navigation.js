const menu = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#main-navigation');
const groups = Array.from(navigation.querySelectorAll('.group-toggle'));
const desktop = window.matchMedia('(min-width: 1024px)');

function setGroup(button, expanded) {
  button.setAttribute('aria-expanded', String(expanded));
  document.getElementById(button.getAttribute('aria-controls')).hidden = !expanded;
}

function closeGroups() {
  groups.forEach((button) => setGroup(button, false));
}

function setMenu(expanded) {
  menu.setAttribute('aria-expanded', String(expanded));
  navigation.hidden = !desktop.matches && !expanded;
  if (!expanded) closeGroups();
}

setMenu(false);
desktop.addEventListener('change', () => setMenu(false));
menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') === 'false'));

groups.forEach((button) => {
  button.addEventListener('click', () => {
    const shouldOpen = button.getAttribute('aria-expanded') === 'false';
    closeGroups();
    setGroup(button, shouldOpen);
  });
});

navigation.addEventListener('click', (event) => {
  if (event.target.closest('a')) setMenu(false);
});
document.addEventListener('click', (event) => {
  if (!navigation.contains(event.target) && !menu.contains(event.target)) setMenu(false);
});
document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  const openGroup = groups.find((button) => button.getAttribute('aria-expanded') === 'true');
  if (openGroup) {
    setGroup(openGroup, false);
    openGroup.focus();
  } else if (menu.getAttribute('aria-expanded') === 'true') {
    setMenu(false);
    menu.focus();
  }
});
