export class Standard_file {

    // Échappe les caractères spéciaux pour éviter l'injection HTML
    static escapeHtml(text) {
        let map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // Retourne la classe d’icône selon l’extension et le provider
    static getIconByFileType(filename, provider = 'fa') {
        let ext = '';
        let lastDot = filename.lastIndexOf('.');
        if (lastDot !== -1) {
            ext = filename.substring(lastDot + 1).toLowerCase();
        }
        let faIcons = {
            pdf: 'fa-solid fa-file-pdf',
            doc: 'fa-solid fa-file-word',
            docx: 'fa-solid fa-file-word',
            xls: 'fa-solid fa-file-excel',
            xlsx: 'fa-solid fa-file-excel',
            jpg: 'fa-solid fa-file-image',
            jpeg: 'fa-solid fa-file-image',
            png: 'fa-solid fa-file-image',
            gif: 'fa-solid fa-file-image',
            zip: 'fa-solid fa-file-zipper',
            rar: 'fa-solid fa-file-zipper',
            txt: 'fa-solid fa-file-lines',
            mp3: 'fa-solid fa-file-audio',
            mp4: 'fa-solid fa-file-video',
            default: 'fa-solid fa-file'
        };
        let bxIcons = {
            pdf: 'bx bxs-file-pdf',
            doc: 'bx bxs-file-doc',
            docx: 'bx bxs-file-doc',
            xls: 'bx bxs-file',
            xlsx: 'bx bxs-file',
            jpg: 'bx bxs-file-image',
            jpeg: 'bx bxs-file-image',
            png: 'bx bxs-file-image',
            gif: 'bx bxs-file-image',
            zip: 'bx bxs-file-archive',
            rar: 'bx bxs-file-archive',
            txt: 'bx bxs-file-txt',
            mp3: 'bx bxs-file-music',
            mp4: 'bx bxs-file-video',
            default: 'bx bxs-file'
        };
        let iconClass = provider === 'fa' ? (faIcons[ext] || faIcons['default']) : (bxIcons[ext] || bxIcons['default']);
        return iconClass;
    }

    // Retourne le HTML sécurisé d’une box contenant l’icône
    static getIconBox(filename, provider = 'fa', size = '2x') {
        let iconClass = this.getIconByFileType(filename, provider);
        let safeFilename = this.escapeHtml(filename);
        let html = '';
        if (provider === 'fa') {
            html = `<div class="file-icon-box" title="${safeFilename}"><i class="${iconClass} fa-${size}"></i></div>`;
        } else {
            html = `<div class="file-icon-box" title="${safeFilename}"><i class="${iconClass}" style="font-size:2em"></i></div>`;
        }
        return html;
    }

    // Ouvre le fichier dans un nouvel onglet si c’est un format visuel, sinon télécharge
    static openFile(url, filename) {
        if (!this.isSafeUrl(url)) return;
        let ext = '';
        let lastDot = filename.lastIndexOf('.');
        if (lastDot !== -1) {
            ext = filename.substring(lastDot + 1).toLowerCase();
        }
        let openable = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'mp4'];
        if (openable.includes(ext)) {
            window.open(url, '_blank', 'noopener,noreferrer');
        } else {
            this.downloadFile(url, filename);
        }
    }

    // Déclenche le téléchargement du fichier
    static downloadFile(url, filename) {
        if (!this.isSafeUrl(url)) return;
        let a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    // Vérifie que l’URL est bien http(s) et ne contient pas de javascript: ou data:
    static isSafeUrl(url) {
        try {
            let u = new URL(url, window.location.origin);
            if (u.protocol === 'http:' || u.protocol === 'https:') {
                return !/^javascript:|^data:/i.test(url);
            }
        } catch (e) {
            return false;
        }
        return false;
    }
}

export default Standard_file;
window.Standard_file = Standard_file;
