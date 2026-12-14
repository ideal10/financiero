<script setup>
/**
 * Visual editor (Tiptap) that reads and writes Markdown, the same one
 * ideal-10.com's panel uses: whoever writes sees the formatting (headings,
 * bold, lists, links, images) instead of Markdown marks, but v-model is the
 * Markdown that gets saved and rendered on the server
 * (App\Home\Publications\MarkdownRenderer). It only offers what Markdown can
 * hold, so what you see is what is published. "Ver Markdown" switches to
 * the raw text.
 *
 * "Insertar imagen" (only with uploadUrl) uploads a picked image (POST
 * `image`, answered with {status, url, alt} or {status: false, msg}) and
 * inserts it at the cursor. Styles: .md-editor in css/style.css.
 */
import { Image } from '@tiptap/extension-image';
import { Markdown } from '@tiptap/markdown';
import { StarterKit } from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';

const content = defineModel({ type: [String, null], default: '' });
const props = defineProps({
    uploadUrl: String,
    id: { type: String, default: 'content' },
    label: { type: String, default: 'Contenido' },
});

const raw = ref(false);
const uploading = ref(false);
const uploadError = ref('');
const imageInput = ref(null);
const linkOpen = ref(false);
const linkUrl = ref('');
const linkInput = ref(null);
let lastEmitted = content.value ?? '';

const editor = useEditor({
    content: content.value ?? '',
    contentType: 'markdown',
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            underline: false,
            strike: false,
            code: false,
            codeBlock: false,
            blockquote: false,
            horizontalRule: false,
            link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
        }),
        Image,
        Markdown,
    ],
    editorProps: {
        attributes: { class: 'md-editor-content', 'aria-label': props.label },
    },
    onUpdate: ({ editor }) => {
        lastEmitted = editor.getMarkdown();
        content.value = lastEmitted;
    },
});

watch(content, (value) => {
    if (!editor.value || raw.value || (value ?? '') === lastEmitted) return;
    lastEmitted = value ?? '';
    editor.value.commands.setContent(lastEmitted, { contentType: 'markdown', emitUpdate: false });
});

onBeforeUnmount(() => editor.value?.destroy());

function toggleRaw() {
    if (raw.value) {
        lastEmitted = content.value ?? '';
        editor.value.commands.setContent(lastEmitted, { contentType: 'markdown', emitUpdate: false });
    }
    raw.value = !raw.value;
}

const active = (name, attrs) => editor.value?.isActive(name, attrs) ?? false;
const run = (fn) => fn(editor.value.chain().focus()).run();

const tools = [
    { label: 'Título', text: 'T', active: () => active('heading', { level: 3 }), action: () => run((c) => c.toggleHeading({ level: 3 })) },
    { label: 'Negrita', text: 'B', class: 'is-bold', active: () => active('bold'), action: () => run((c) => c.toggleBold()) },
    { label: 'Cursiva', text: 'I', class: 'is-italic', active: () => active('italic'), action: () => run((c) => c.toggleItalic()) },
    { label: 'Lista con viñetas', text: '•', active: () => active('bulletList'), action: () => run((c) => c.toggleBulletList()) },
    { label: 'Lista numerada', text: '1.', active: () => active('orderedList'), action: () => run((c) => c.toggleOrderedList()) },
];

async function openLink() {
    linkUrl.value = editor.value.getAttributes('link').href ?? '';
    linkOpen.value = true;
    await nextTick();
    linkInput.value?.focus();
}

function applyLink() {
    const url = linkUrl.value.trim();
    run((c) => (url ? c.extendMarkRange('link').setLink({ href: url }) : c.extendMarkRange('link').unsetLink()));
    linkOpen.value = false;
}

function pickImage() {
    uploadError.value = '';
    imageInput.value.click();
}

async function uploadImage(event) {
    const file = event.target.files[0];
    event.target.value = '';
    if (!file) return;

    const data = new FormData();
    data.append('image', file);
    uploading.value = true;

    try {
        const response = await fetch(props.uploadUrl, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
        const body = await response.json();
        if (!body.status) {
            throw new Error(body.msg);
        }
        if (raw.value) toggleRaw();
        run((c) => c.setImage({ src: body.url, alt: body.alt ?? '' }));
    } catch (e) {
        uploadError.value = e.message || 'No se pudo subir la imagen. Intente de nuevo.';
    } finally {
        uploading.value = false;
    }
}
</script>

<template>
    <div class="md-editor">
        <div class="md-editor-toolbar" role="toolbar" aria-label="Formato">
            <template v-if="!raw && editor">
                <button v-for="tool in tools" :key="tool.label" type="button" :title="tool.label" :aria-label="tool.label" :aria-pressed="tool.active() ? 'true' : 'false'"
                        :class="['md-editor-tool', tool.class, { 'is-active': tool.active() }]" @click="tool.action()">{{ tool.text }}</button>
                <button type="button" title="Enlace" aria-label="Enlace" :aria-pressed="active('link') ? 'true' : 'false'"
                        :class="['md-editor-tool', { 'is-active': active('link') }]" @click="openLink">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" /></svg>
                </button>
                <template v-if="uploadUrl">
                    <input ref="imageInput" type="file" accept="image/jpeg,image/png,image/webp" class="md-editor-file" tabindex="-1" @change="uploadImage">
                    <button type="button" class="md-editor-tool is-wide" :disabled="uploading" @click="pickImage">{{ uploading ? 'Subiendo…' : 'Insertar imagen' }}</button>
                </template>
                <span class="md-editor-separator" aria-hidden="true"></span>
                <button type="button" title="Deshacer" aria-label="Deshacer" class="md-editor-tool" :disabled="!editor.can().undo()" @click="run((c) => c.undo())">↶</button>
                <button type="button" title="Rehacer" aria-label="Rehacer" class="md-editor-tool" :disabled="!editor.can().redo()" @click="run((c) => c.redo())">↷</button>
            </template>
            <button type="button" class="md-editor-raw" :aria-pressed="raw ? 'true' : 'false'" @click="toggleRaw">{{ raw ? 'Volver al editor visual' : 'Ver Markdown' }}</button>
        </div>

        <form v-if="linkOpen && !raw" class="md-editor-link" @submit.prevent="applyLink">
            <label :for="id + '-link'">Dirección del enlace</label>
            <input :id="id + '-link'" ref="linkInput" v-model="linkUrl" type="url" placeholder="https://…" @keydown.esc.prevent="linkOpen = false">
            <button type="submit" class="btn btn-primary">Aplicar</button>
            <button type="button" class="btn btn-secondary" @click="linkOpen = false">Cancelar</button>
        </form>

        <EditorContent v-show="!raw" :editor="editor" />
        <textarea v-if="raw" :id="id" v-model="content" rows="16" class="md-editor-textarea"></textarea>

        <p v-if="uploadError" class="md-editor-error" role="alert">{{ uploadError }}</p>
    </div>
</template>
