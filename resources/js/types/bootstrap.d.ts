declare module 'bootstrap' {
    type ModalOptions = {
        backdrop?: boolean | 'static';
        keyboard?: boolean;
        focus?: boolean;
    };

    export class Modal {
        static getOrCreateInstance(element: Element, options?: ModalOptions): Modal;
        show(): void;
        hide(): void;
        dispose(): void;
    }
}
