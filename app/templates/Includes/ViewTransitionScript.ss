<%--
    Seitenwechsel mit Cross-Document View Transitions (Chrome/Edge, Safari 18.2+; andere Browser navigieren normal).
    Muss im <head> stehen: pagereveal feuert vor dem ersten Rendern der neuen Seite.

    1. Bereichswechsel über den Umschalter (js/modules/area-switch.js → sessionStorage "cl-vt"):
       Kreis aus dem Klickpunkt + Logo-Morph (html[data-vt="circle"], html[data-mark-from]).

    2. Richtung: Beim Zurück-Navigieren gleitet der Inhalt andersherum (html[data-vt-dir="back"]).

    3. Morph "Karte wird zur Seite":
         <article data-vt-morph> … <a href="/ziel"> … </article>    Karte/Kachel, die einen Link enthält (oder selbst ein Link ist)
         <section data-vt-morph-target>                             Element der Zielseite, zu dem sie wird (der erste zählt)
       Führt die Navigation zum Link einer Karte, bekommen Karte und Ziel beide den Namen "vt-morph";
       zurück funktioniert es genauso. Ohne passende Karte morpht das Ziel der alten Seite in das der neuen
       (z. B. Hero → Hero innerhalb eines Bereichs). Gedacht auch für das Portfolio: Projektkarte → Projektseite.
--%>
<script>
    (function (d, w) {
        var r = d.documentElement;
        r.classList.add('js');
        setTimeout(function () { if (!r.classList.contains('motion-ready')) r.classList.remove('js'); }, 3000);

        var o = null;
        try {
            o = JSON.parse(sessionStorage.getItem('cl-vt') || 'null');
            sessionStorage.removeItem('cl-vt');
        } catch (err) {}
        if (o && Date.now() - o.t > 5000) o = null;

        // Logo startet im alten Bereich und morpht nach dem Aufdecken in den neuen
        var morphLogo = function () {
            requestAnimationFrame(function () { requestAnimationFrame(function () { delete r.dataset.markFrom; }); });
        };
        if (o && o.from) r.dataset.markFrom = o.from;
        if (!('onpagereveal' in w)) {
            if (o) addEventListener('DOMContentLoaded', morphLogo);
            return;
        }

        var clean = function (url) {
            var u = new URL(url, location.href);
            var path = u.pathname.slice(-1) === '/' ? u.pathname.slice(0, -1) : u.pathname; // ohne Regex: das Template frisst Backslashes
            return u.origin + path;
        };
        var visible = function (el) {
            var b = el.getBoundingClientRect();
            return b.bottom > 0 && b.top < innerHeight && getComputedStyle(el).opacity !== '0';
        };
        // Element, das zu/aus der Seite "url" morphen soll: passende Karte, sonst das Ziel-Element
        var morphSource = function (url) {
            var target = url && clean(url);
            var cards = d.querySelectorAll('[data-vt-morph]');
            for (var i = 0; i < cards.length; i++) {
                var link = cards[i].matches('a[href]') ? cards[i] : cards[i].querySelector('a[href]');
                if (link && target && clean(link.href) === target && visible(cards[i])) return cards[i];
            }
            var own = d.querySelector('[data-vt-morph-target]');
            return own && visible(own) ? own : null;
        };
        var name = function (el) {
            if (el) el.style.viewTransitionName = 'vt-morph';
            return el;
        };

        // Alte Seite: kurz vor dem Schnappschuss
        addEventListener('pageswap', function (e) {
            if (!e.viewTransition || !e.activation) return;
            var circle = false;
            try { circle = !!sessionStorage.getItem('cl-vt'); } catch (err) {}
            if (circle) return; // Bereichswechsel: Kreis statt Morph
            name(morphSource(e.activation.entry.url));
        });

        // Neue Seite: vor dem ersten Rendern
        var unname = function () {
            var m = d.querySelectorAll('[style*="vt-morph"]');
            for (var i = 0; i < m.length; i++) m[i].style.viewTransitionName = '';
        };

        addEventListener('pagereveal', function (e) {
            // Daten vom Bereichswechsel nur beim ersten Aufdecken nutzen (nicht nach Rückkehr aus dem Back-Forward-Cache)
            var sw = o;
            o = null;
            unname();
            if (!sw) delete r.dataset.vt; // dort kann noch die Kreis-Markierung vom Wegnavigieren stehen
            var vt = e.viewTransition;
            if (!vt) return sw ? morphLogo() : undefined;
            vt.ready.catch(function () {}); // übersprungene Übergänge (z. B. Formular-Absenden) nicht als Fehler melden

            var act = w.navigation && navigation.activation;
            if (act && act.navigationType === 'traverse' && act.from && act.entry.index < act.from.index) {
                r.dataset.vtDir = 'back';
            }

            if (sw) {
                r.style.setProperty('--vt-x', sw.x + 'px');
                r.style.setProperty('--vt-y', sw.y + 'px');
                r.dataset.vt = sw.type;
                vt.ready.then(morphLogo, morphLogo);
            } else {
                name(morphSource(act && act.from && act.from.url));
            }

            vt.finished.finally(function () {
                delete r.dataset.vt;
                delete r.dataset.vtDir;
                unname();
            });
        });
    })(document, window);
</script>
<%-- Erst rendern, wenn der Inhalt bis zum Footer geparst ist – sonst fehlen Morph-Ziele im ersten Bild --%>
<link rel="expect" href="#footer" blocking="render">
