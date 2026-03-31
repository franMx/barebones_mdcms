// Guardar markdown original antes del render
const rawMarkdown = document.getElementById("content").innerText;
let raw = rawMarkdown;

// [[links]] → markdown links
raw = raw.replace(/\[\[(.*?)\]\]/g, (match, p1) => `[${p1}](${p1})`);

// Render markdown
const html = marked.parse(raw);
const contentDiv = document.getElementById("content");
contentDiv.innerHTML = html;
contentDiv.style.display = "block";

// Links internos: ajustar hrefs relativos a ?page=
document.querySelectorAll("#main a").forEach(a => {
    const href = a.getAttribute("href");
    if (href && !href.startsWith("http") && !href.startsWith("#") && !href.includes("?page=")) {
        a.setAttribute("href", `?page=${href}`);
    }
});

// =======================
// 🔍 Buscador
// =======================
const search = document.getElementById("search");

search.addEventListener("input", () => {
    const term = search.value.toLowerCase();

    document.querySelectorAll("#sidebar .sidebar-link").forEach(a => {
        const text = a.innerText.toLowerCase();
        const match = text.includes(term);
        a.style.display = match ? "block" : "none";
    });

    // Mostrar/ocultar carpetas según si tienen resultados visibles
    document.querySelectorAll(".folder-group").forEach(group => {
        const hasVisible = [...group.querySelectorAll(".sidebar-link")]
            .some(a => a.style.display !== "none");
        group.style.display = hasVisible || term === "" ? "block" : "none";
        if (hasVisible && term !== "") {
            group.classList.add("open");
        }
    });
});

// =======================
// 📁 Acordeón de carpetas
// =======================
function toggleFolder(header) {
    const group = header.closest(".folder-group");
    group.classList.toggle("open");
}

// =======================
// 📝 Editor (Toast UI)
// =======================
let editor;
let currentEditing = null;

function getDocPath() {
    return document.getElementById("docName").value.trim();
}

function initEditor() {
    if (editor) return;

    editor = new toastui.Editor({
        el: document.querySelector('#editor'),
        height: '400px',
        initialEditType: 'wysiwyg',
        previewStyle: 'vertical',
        hooks: {
            addImageBlobHook: async (blob, callback) => {
                const docPath = getDocPath();
                const formData = new FormData();
                formData.append('image', blob);
                formData.append('docPath', docPath);

                try {
                    const res = await fetch('upload.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    if (data.url) {
                        callback(data.url, blob.name || 'imagen');
                    } else {
                        alert('Error al subir imagen: ' + (data.error || 'desconocido'));
                    }
                } catch (e) {
                    alert('Error de red al subir imagen');
                }
            }
        }
    });
}

function openEditor() {
    currentEditing = null;
    document.getElementById("docName").value = "";
    document.getElementById("docName").disabled = false;
    document.getElementById("editorModal").style.display = "flex";
    initEditor();
    editor.setMarkdown("");
}

function editDoc(name) {
    currentEditing = name;
    document.getElementById("docName").value = name;
    document.getElementById("docName").disabled = true;
    document.getElementById("editorModal").style.display = "flex";
    initEditor();
    editor.setMarkdown(rawMarkdown);
}

function closeEditor() {
    document.getElementById("editorModal").style.display = "none";
}

// 🗑 Borrar doc
async function deleteDoc(page) {
    if (!confirm(`¿Borrar "${page}" y sus imágenes? Esto no se puede deshacer.`)) return;

    const res = await fetch('delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ page })
    });

    const data = await res.json();

    if (data.ok) {
        location.href = '?page=index';
    } else {
        alert('Error: ' + (data.error || 'desconocido'));
    }
}

// 💾 Guardar doc
async function saveDoc() {
    const name = document.getElementById("docName").value.trim();
    const content = editor.getMarkdown();

    if (!name) {
        alert("Escribe un nombre para el documento");
        return;
    }

    const res = await fetch("save.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            name,
            content,
            overwrite: currentEditing !== null
        })
    });

    const data = await res.text();

    if (data === "ok") {
        location.href = `?page=${name}`;
    } else {
        alert("Error: " + data);
    }
}
