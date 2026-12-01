document.documentElement.classList.add('js');

const menu = document.querySelector('.nav-links');
const menuButton = document.querySelector('.menu-toggle');
function showMenu(open) {
  menu.classList.toggle('is-open', open);
  menuButton.setAttribute('aria-expanded', String(open));
}
menuButton.addEventListener('click', () => showMenu(!menu.classList.contains('is-open')));
menu.addEventListener('click', () => showMenu(false));
document.addEventListener('click', event => {
  if (!menu.contains(event.target) && !menuButton.contains(event.target)) showMenu(false);
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && menu.classList.contains('is-open')) {
    showMenu(false);
    menuButton.focus();
  }
});
const themeButton = document.querySelector('.theme-toggle');
const preference = matchMedia('(prefers-color-scheme: dark)');
let selected;
try { selected = localStorage.getItem('portfolio-theme'); } catch {}
function applyTheme(theme) {
  const dark = theme === 'dark';
  document.documentElement.dataset.theme = theme;
  const label = dark ? 'Light mode' : 'Dark mode';
  themeButton.querySelector('.theme-label').textContent = label;
  themeButton.setAttribute('aria-label', 'Switch to ' + label.toLowerCase());
  themeButton.setAttribute('aria-pressed', String(dark));
}
function applyPreference() { applyTheme(selected || (preference.matches ? 'dark' : 'light')); }
applyPreference();
preference.addEventListener('change', applyPreference);
themeButton.addEventListener('click', () => {
  selected = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  applyTheme(selected);
  try { localStorage.setItem('portfolio-theme', selected); } catch {}
});

const links = [...menu.querySelectorAll('a')];
const sections = links.map(link => document.getElementById(link.hash.slice(1)));
let scheduled = false;
function highlight() {
  const atEnd = Math.ceil(scrollY + innerHeight) >= document.documentElement.scrollHeight;
  let current = 0;
  sections.forEach((section, index) => {
    if (section && (atEnd || section.getBoundingClientRect().top <= 130)) current = index;
  });
  links.forEach((link, index) => {
    if (index === current) link.setAttribute('aria-current', 'location');
    else link.removeAttribute('aria-current');
  });
  scheduled = false;
}
function scheduleHighlight() {
  if (!scheduled) { scheduled = true; requestAnimationFrame(highlight); }
}
addEventListener('scroll', scheduleHighlight, {passive: true});
addEventListener('resize', scheduleHighlight);
highlight();

const viewer = document.getElementById('viewer');
if (viewer && typeof viewer.showModal === 'function') {
  const preview = viewer.querySelector('img');
  const caption = viewer.querySelector('p');
  const previous = viewer.querySelector('[data-prev]');
  const next = viewer.querySelector('[data-next]');
  let pictures = [];
  let index = 0;
  function display(offset) {
    index = (index + offset + pictures.length) % pictures.length;
    const link = pictures[index];
    preview.src = link.href;
    preview.alt = link.querySelector('img').alt;
    caption.textContent = preview.alt + (pictures.length > 1 ? ' · ' + (index + 1) + ' / ' + pictures.length : '');
    previous.hidden = next.hidden = pictures.length === 1;
  }
  document.querySelectorAll('[data-view]').forEach(link => link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    pictures = [...link.closest('.project').querySelectorAll('[data-view]')];
    index = pictures.indexOf(link);
    display(0);
    viewer.showModal();
  }));
  previous.addEventListener('click', () => display(-1));
  next.addEventListener('click', () => display(1));
  viewer.querySelector('[data-close]').addEventListener('click', () => viewer.close());
  viewer.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft') display(-1);
    if (event.key === 'ArrowRight') display(1);
  });
}
