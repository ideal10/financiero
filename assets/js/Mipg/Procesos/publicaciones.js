/*
 * Procesos › Publicaciones › Crear / Ver: the publication form with the
 * Markdown editor (assets/js/build/markdown-editor.js, built from
 * resources/editor, which defines window.MarkdownEditor on the global Vue).
 */
const form = JSON.parse(document.getElementById('publication-form-data').textContent);
await import(form.urls.editor);

const app = {
    components: { 'markdown-editor': window.MarkdownEditor },
    data() {
        return {
            ...form.publication,
            urls: form.urls,
            canDelete: form.canDelete,
            image: null,
            removeImage: false,
            errors: {},
            isLoading: false,
        };
    },
    methods: {
        pickCover(event) {
            this.image = event.target.files[0] ?? null;
            this.removeImage = false;
        },
        async save() {
            const body = new FormData();
            body.append('id', this.id);
            body.append('title', this.title);
            body.append('content', this.content ?? '');
            body.append('link', this.link ?? '');
            body.append('startsOn', this.startsOn ?? '');
            body.append('endsOn', this.endsOn ?? '');
            body.append('importance', this.importance);
            body.append('published', this.published ? '1' : '0');
            body.append('removeImage', this.removeImage ? '1' : '0');
            if (this.image) {
                body.append('image', this.image);
            }

            // The loader covers everything, Swal included: it goes away as
            // soon as the answer arrives, before any message is shown.
            let result;
            this.isLoading = true;
            try {
                result = await (await fetch(this.urls.save, { method: 'POST', body })).json();
            } catch {
                result = { status: false, msg: 'No se pudo guardar. Intente de nuevo.' };
            } finally {
                this.isLoading = false;
            }

            this.errors = result.errors ?? {};
            if (!result.status) {
                Swal.fire('Error', result.msg, 'error');
                return;
            }
            await Swal.fire('Guardado', result.msg, 'success');
            window.location.href = this.urls.view + result.id;
        },
        async remove() {
            const answer = await Swal.fire({
                title: '¿Eliminar esta publicación?',
                text: 'Dejará de verse en el inicio. Esta acción no se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
            });
            if (!answer.isConfirmed) {
                return;
            }

            const body = new FormData();
            body.append('id', this.id);
            let result;
            this.isLoading = true;
            try {
                result = await (await fetch(this.urls.delete, { method: 'POST', body })).json();
            } catch {
                result = { status: false, msg: 'No se pudo eliminar. Intente de nuevo.' };
            } finally {
                this.isLoading = false;
            }
            if (!result.status) {
                Swal.fire('Error', result.msg, 'error');
                return;
            }
            window.location.href = this.urls.search;
        },
    },
};
Vue.createApp(app).mount('#myapp');
