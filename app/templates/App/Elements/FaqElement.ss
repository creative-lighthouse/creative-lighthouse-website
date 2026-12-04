<div class="section section--faq">
    <div class="section_content container faq">
        <div class="faq_head">
            <% if $ShowTitle %>
                <h2 class="section_title" data-split>$Title</h2>
            <% end_if %>
            <% if $Intro %><div class="faq_intro typography">$Intro</div><% end_if %>
        </div>

        <div class="faq_list" data-module="accordion">
            <% loop $Items %>
                <details class="faq_item" data-animate-item>
                    <summary class="faq_question">
                        <span>$Question</span>
                        <span class="faq_icon" aria-hidden="true"></span>
                    </summary>
                    <div class="faq_answer">
                        <div class="faq_answer_inner typography">$Answer</div>
                    </div>
                </details>
            <% end_loop %>
        </div>
    </div>
</div>
