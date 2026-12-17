<style>
.bl-capa-preview {
    width: 100%;
    max-height: 260px;
    object-fit: contain;
    border-radius: 6px;
    background: #fff;
    margin-bottom: 0.5rem;
}
.bl-imagens {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 0.6rem;
}
.bl-img-card {
    position: relative;
    border: 1px solid #e3e8ee;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
}
.bl-img-card img {
    display: block;
    width: 100%;
    height: 120px;
    object-fit: cover;
    background: #f5f8fb;
}
.bl-img-ordem {
    position: absolute;
    top: 6px;
    left: 6px;
    min-width: 20px;
    padding: 0 5px;
    border-radius: 4px;
    background: rgba(40, 72, 102, 0.9);
    color: #fff;
    font-size: 0.68rem;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
}
.bl-img-acoes {
    position: absolute;
    top: 6px;
    right: 6px;
    display: flex;
    gap: 3px;
}
.bl-img-acoes button {
    width: 22px;
    height: 22px;
    padding: 0;
    border: 0;
    border-radius: 4px;
    background: rgba(20, 30, 40, 0.78);
    color: #fff;
    font-size: 11px;
    line-height: 22px;
    cursor: pointer;
}
.bl-img-acoes button:hover { background: #284866; }
.bl-img-acoes button:disabled { opacity: 0.35; cursor: default; }
.bl-img-adicionar {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    margin-top: 0.75rem;
    padding: 0.7rem;
    border: 2px dashed #c5d3e0;
    border-radius: 8px;
    background: #f5f8fb;
    color: #284866;
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
}
.bl-img-adicionar:hover,
#zona-imagens.is-drag .bl-img-adicionar { border-color: #51cbce; background: #f0f9fa; }
.bl-img-input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
.bl-estat { display: flex; gap: 0.6rem; }
.bl-estat div { flex: 1; text-align: center; background: #f5f8fb; border: 1px solid #e3e8ee; border-radius: 8px; padding: 0.5rem; }
.bl-estat strong { display: block; font-size: 1.2rem; color: #284866; }
.bl-estat span { font-size: 0.7rem; text-transform: uppercase; color: #6b7c8f; }
</style>
