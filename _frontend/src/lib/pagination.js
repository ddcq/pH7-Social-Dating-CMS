import u from 'umbrellajs';

export function renderPagination(container, curPage, totalPages, onPageClick) {
  if (totalPages <= 1) { u(container).html(''); u(container).addClass('hidden'); return; }
  u(container).removeClass('hidden');

  let h = '<div class="flex gap-2">';
  h += `<button class="px-3 py-1.5 rounded-full border border-border bg-white text-gray text-sm font-medium transition-all hover:border-primary/30 hover:text-primary${curPage === 1 ? ' opacity-40 pointer-events-none' : ''}" data-p="${curPage - 1}">&laquo;</button>`;
  for (let i = 1; i <= totalPages; i++) {
    const active = i === curPage ? ' bg-primary text-white border-primary' : ' bg-white text-gray border-border hover:border-primary/30 hover:text-primary';
    h += `<button class="px-3 py-1.5 rounded-full border text-sm font-medium transition-all${active}" data-p="${i}">${i}</button>`;
  }
  h += `<button class="px-3 py-1.5 rounded-full border border-border bg-white text-gray text-sm font-medium transition-all hover:border-primary/30 hover:text-primary${curPage === totalPages ? ' opacity-40 pointer-events-none' : ''}" data-p="${curPage + 1}">&raquo;</button></div>`;
  u(container).html(h);

  u(container).on('click', 'button[data-p]', (e) => {
    const btn = e.target.closest('button[data-p]');
    if (!btn || btn.disabled) return;
    onPageClick(parseInt(btn.dataset.p, 10));
  });
}
