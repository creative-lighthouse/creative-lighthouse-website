<footer class="footer" id="footer" data-animate="fade-in">
    <div class="footer_glow" aria-hidden="true"></div>
    <div class="footer_motif" aria-hidden="true"><% include Motif Tower=1 %></div>
    <div class="footer_inner container">
        <div class="footer_brand">
            <p class="footer_claim" data-split>Lass uns etwas<br>zum Leuchten bringen.</p>
        </div>

        <div class="footer_cols">
            <% if $Area %>
                <div class="footer_col">
                    <p class="footer_heading">$Area.MenuTitle</p>
                    <ul class="footer_list">
                        <% loop $AreaMenu %>
                            <li><a href="$Link">$MenuTitle</a></li>
                        <% end_loop %>
                        <% loop $AreaMenu("footer") %>
                            <li><a href="$Link">$MenuTitle</a></li>
                        <% end_loop %>
                    </ul>
                </div>
            <% end_if %>
            <% if $Area.Email || $Area.Phone || $Area.SocialLinks %>
                <div class="footer_col">
                    <p class="footer_heading">Kontakt</p>
                    <ul class="footer_list">
                        <% with $Area %>
                            <% if $Email %><li><a href="mailto:$Email">$Email</a></li><% end_if %>
                            <% if $Phone %><li>$Phone</li><% end_if %>
                            <% loop $SocialLinks %>
                                <li><a href="$URL" target="_blank" rel="noopener">$Title</a></li>
                            <% end_loop %>
                        <% end_with %>
                    </ul>
                </div>
            <% end_if %>
            <div class="footer_col">
                <p class="footer_heading">Bereiche</p>
                <ul class="footer_list">
                    <%-- Zurück zur Landingpage außerhalb der Bereiche (auf ihr selbst überflüssig) --%>
                    <% if $Area %><li><a href="$BaseHref">Übersicht</a></li><% end_if %>
                    <% loop $AreaSwitch %>
                        <li><a href="$Link" class="footer_area footer_area--$Theme">$Title</a></li>
                    <% end_loop %>
                </ul>
            </div>
        </div>
    </div>
    <div class="footer_bottom container">
        <span>© $Now.Year <% if $Area.LegalName %>$Area.LegalName<% else %>$SiteConfig.Title<% end_if %></span>
        <% if $LegalLinks %>
            <nav class="footer_legal" aria-label="Rechtliches">
                <% loop $LegalLinks %><a href="$Link">$Title</a><% end_loop %>
            </nav>
        <% end_if %>
    </div>
</footer>
