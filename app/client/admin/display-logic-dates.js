/**
 * Ergänzung zu silverstripe/display-logic (CMS): Das Modul reagiert nur auf Text-, E-Mail- und Zahlenfelder.
 * Silverstripe 6 nutzt für DateField/TimeField aber input[type=date|time] – ohne diese Ergänzung bleiben
 * Felder wie „Uhrzeit“ (displayIf('StartDate')->isNotEmpty()) dauerhaft ausgeblendet.
 * Eingebunden über LeftAndMain.extra_requirements_javascript (app/_config/cms.yml).
 */
(function ($) {
    $.entwine('ss', ($) => {
        $('div.display-logic-dispatcher input[type="date"], '
            + 'div.display-logic-dispatcher input[type="time"], '
            + 'div.display-logic-dispatcher input[type="datetime-local"], '
            + 'div.display-logic-dispatcher input[type="url"]').entwine({
            onmatch() {
                this._super();
                this.closest('.display-logic-dispatcher').notify();
            },
            oninput() {
                this.closest('.display-logic-dispatcher').notify();
            },
            onchange() {
                this.closest('.display-logic-dispatcher').notify();
            },
        });
    });
}(jQuery));
