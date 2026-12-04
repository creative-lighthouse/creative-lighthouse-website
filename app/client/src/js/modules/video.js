/**
 * Video mit Zwei-Klick-Lösung: YouTube/Vimeo werden erst geladen, wenn jemand auf „Abspielen“ klickt.
 * <div data-module="video" data-src="https://www.youtube-nocookie.com/embed/…"> <img> <button> </div>
 */
export default function video(el) {
    const button = el.querySelector('button');
    if (!button || !el.dataset.src) return;

    button.addEventListener('click', () => {
        const iframe = document.createElement('iframe');
        iframe.src = el.dataset.src;
        iframe.title = 'Video';
        iframe.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
        iframe.allowFullscreen = true;
        el.classList.add('is-playing');
        el.replaceChildren(iframe);
        iframe.focus();
    }, { once: true });
}
