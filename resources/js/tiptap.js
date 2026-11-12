// Tiptap set up for Kairo (plan D10): the editor of pages and of a project's description. The editor component
// (editor.js) loads this file the first time an editor opens, so screens without one never download it.
import { Editor, Extension } from '@tiptap/core';
import Highlight from '@tiptap/extension-highlight';
import Image from '@tiptap/extension-image';
import { TaskItem, TaskList } from '@tiptap/extension-list';
import { TableKit } from '@tiptap/extension-table';
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import Suggestion from '@tiptap/suggestion';

// o: element, content (HTML or JSON), placeholder, label, tick() after every change of state, change() after every change
// of the document, files(list, pos) for files pasted or dropped in, and slash: the "/" menu the component draws
// (items(query), run(item, chain), show(props), key(event), hide()).
export function createEditor(o) {
    const Slash = Extension.create({
        name: 'slash',
        addProseMirrorPlugins() {
            return [
                Suggestion({
                    editor: this.editor,
                    char: '/',
                    allow: ({ editor }) => !editor.isActive('codeBlock'), // a "/" in code is just a slash
                    items: ({ query }) => o.slash.items(query),
                    command: ({ editor, range, props }) => o.slash.run(props, editor.chain().focus().deleteRange(range)),
                    render: () => ({ onStart: o.slash.show, onUpdate: o.slash.show, onKeyDown: ({ event }) => o.slash.key(event), onExit: o.slash.hide }),
                }),
            ];
        },
    });
    const files = (list) => [...(list || [])];

    return new Editor({
        element: o.element,
        content: o.content,
        editable: o.editable !== false, // Page được chia sẻ chỉ đọc (Đợt 14)
        extensions: [
            // blob: is where the mockup keeps uploads (it has no server); every other link goes through Tiptap's own
            // check, which refuses javascript: and the like.
            StarterKit.configure({ link: { defaultProtocol: 'https', isAllowedUri: (url, ctx) => url.startsWith('blob:') || ctx.defaultValidate(url) } }),
            Highlight,
            Image,
            TaskList,
            TaskItem.configure({ nested: true }),
            TableKit.configure({ table: { resizable: false } }),
            Placeholder.configure({ placeholder: o.placeholder }),
            Slash,
        ],
        editorProps: {
            attributes: { 'aria-label': o.label },
            // Images and files pasted or dropped in become attachments, then images or links in the text.
            handlePaste: (view, e) => {
                const list = files(e.clipboardData?.files);
                if (!list.length) return false;
                o.files(list);
                return true;
            },
            handleDrop: (view, e, slice, moved) => {
                const list = files(e.dataTransfer?.files);
                if (moved || !list.length) return false;
                o.files(list, view.posAtCoords({ left: e.clientX, top: e.clientY })?.pos);
                return true;
            },
        },
        onTransaction: o.tick,
        onUpdate: o.change,
    });
}
