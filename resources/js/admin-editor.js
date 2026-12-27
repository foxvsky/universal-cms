document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-editor-toc-link]');
    if (!link) return;

    const editor = link.closest('.fi-fo-rich-editor')?.querySelector('[contenteditable="true"]')
        || document.querySelector('.fi-fo-rich-editor [contenteditable="true"]');
    if (!editor) return;

    const headings = [...editor.querySelectorAll('h2,h3,h4')]
        .filter((node) => (node.textContent || '').replace(/\s+/g, ' ').trim() !== '');
    const heading = headings.find((node) => node.id === link.dataset.tocId) || headings[Number(link.dataset.tocIndex)];
    if (!heading) return;

    event.preventDefault();
    heading.scrollIntoView({ behavior: 'smooth', block: 'center' });
    heading.focus?.({ preventScroll: true });
});
