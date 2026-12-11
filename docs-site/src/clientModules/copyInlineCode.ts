/**
 * Inline code in the docs (commands, folder and file names) copies itself on click,
 * or on Enter/Space when focused. Code inside links keeps working as a link.
 */
import ExecutionEnvironment from '@docusaurus/ExecutionEnvironment';

const SELECTOR = '.theme-doc-markdown code, .markdown code';

function copyable(el: Element | null): HTMLElement | null {
  const code = el?.closest?.('code') as HTMLElement | null;
  if (!code || !code.matches(SELECTOR) || code.closest('pre, a')) return null;
  return code;
}

async function copy(code: HTMLElement): Promise<void> {
  const text = code.textContent ?? '';
  try {
    await navigator.clipboard.writeText(text);
  } catch {
    const area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    area.remove();
  }
  code.classList.add('is-copied');
  window.setTimeout(() => code.classList.remove('is-copied'), 1200);
}

function mark(): void {
  document.querySelectorAll<HTMLElement>(SELECTOR).forEach((code) => {
    if (code.closest('pre, a') || code.dataset.copy) return;
    code.dataset.copy = '1';
    code.tabIndex = 0;
    code.title = 'Click to copy';
  });
}

if (ExecutionEnvironment.canUseDOM) {
  document.addEventListener('click', (event) => {
    const code = copyable(event.target as Element);
    if (!code || window.getSelection()?.toString()) return;
    void copy(code);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const code = copyable(event.target as Element);
    if (!code) return;
    event.preventDefault();
    void copy(code);
  });
}

export function onRouteDidUpdate(): void {
  if (ExecutionEnvironment.canUseDOM) window.setTimeout(mark, 0);
}
