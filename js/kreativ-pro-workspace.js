(() => {
    if (!window.FontFace) return;

    document.querySelectorAll('[data-workspace-font]').forEach((specimen, index) => {
        const name = `KreativWorkspace${index}`;
        const font = new FontFace(name, `url(${JSON.stringify(specimen.dataset.workspaceFont)})`);
        font.load().then(loaded => {
            document.fonts.add(loaded);
            specimen.style.fontFamily = `${name}, Georgia, serif`;
        }).catch(() => {
            // The specimen keeps its fallback and the family link remains usable.
        });
    });
})();
