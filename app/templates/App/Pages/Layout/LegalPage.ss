<%-- Datenschutz & Impressum: Impressum aus den Angaben der Bereichsseite, darunter die Datenschutzerklärung --%>
<article class="legal">
    <header class="legal_head container container--narrow">
        <% if $Area %><p class="kicker" data-reveal>$Area.MenuTitle</p><% end_if %>
        <h1 class="legal_title" data-split>$Title</h1>
        <nav class="legal_toc" aria-label="Auf dieser Seite" data-reveal data-reveal-delay="0.3">
            <a href="#impressum">Impressum</a>
            <a href="#datenschutz">Datenschutzerklärung</a>
        </nav>
    </header>

    <div class="legal_body container container--narrow">
        <section id="impressum" class="legal_section typography">
            <h2>Impressum</h2>
            <% with $Area %>
                <% if $LegalName %>
                    <h3>Angaben gemäß § 5 DDG</h3>
                    <p>
                        $LegalName
                        <% if $Street %><br>$Street<% end_if %>
                        <% if $PostalCode || $City %><br>$PostalCode $City<% end_if %>
                    </p>

                    <% if $Representatives %>
                        <h3>Vertreten durch</h3>
                        <p><% loop $Lines("Representatives") %>$Line<% if not $IsLast %><br><% end_if %><% end_loop %></p>
                    <% end_if %>

                    <% if $Email || $Phone %>
                        <h3>Kontakt</h3>
                        <p>
                            <% if $Phone %>Telefon: $Phone<% end_if %>
                            <% if $Email %><% if $Phone %><br><% end_if %>E-Mail: <a href="mailto:$Email">$Email</a><% end_if %>
                        </p>
                    <% end_if %>

                    <% if $RegisterInfo %>
                        <h3>Registereintrag</h3>
                        <p><% loop $Lines("RegisterInfo") %>$Line<% if not $IsLast %><br><% end_if %><% end_loop %></p>
                    <% end_if %>

                    <% if $VatID %>
                        <h3>Umsatzsteuer-ID</h3>
                        <p>Umsatzsteuer-Identifikationsnummer gemäß § 27a UStG: $VatID</p>
                    <% end_if %>

                    <% if $ContentResponsible %>
                        <h3>Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV</h3>
                        <p><% loop $Lines("ContentResponsible") %>$Line<% if not $IsLast %><br><% end_if %><% end_loop %></p>
                    <% end_if %>
                <% else %>
                    <p class="legal_missing">Die Impressumsangaben fehlen noch. Bitte im CMS auf der Bereichsseite unter „Kontakt &amp; Rechtliches“ ausfüllen.</p>
                <% end_if %>
            <% end_with %>
            $ImpressumExtra
        </section>

        <section id="datenschutz" class="legal_section typography">
            <h2>Datenschutzerklärung</h2>
            $Privacy
            <% if $PrivacyDate %><p class="legal_date">Stand: $PrivacyDate.Format("dd.MM.yyyy")</p><% end_if %>
        </section>
    </div>
</article>
