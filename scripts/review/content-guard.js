// Discourage casual copying on the static review. Leave form editing intact.
(() => {
  const isField = node => node instanceof Element &&
    (node.isContentEditable || node.closest('input, textarea, select, [role="textbox"]'));

  for (const type of ['contextmenu', 'dragstart', 'copy', 'cut', 'paste']) {
    document.addEventListener(type, event => {
      if (!isField(event.target)) event.preventDefault();
    });
  }
})();
