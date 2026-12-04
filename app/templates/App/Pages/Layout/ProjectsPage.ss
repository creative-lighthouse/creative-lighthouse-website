<%-- Portfolio-Übersicht: oben die Blöcke der Seite (Hero …), darunter die Einträge als Masonry mit Filtern.
     Gerendert wird nur die erste Seite, weitere lädt js/modules/portfolio.js beim Scrollen nach (ProjectsPageController::cards). --%>
$ElementalArea

<section class="portfolio" id="portfolio" aria-label="Portfolio">
    <div class="container">
        <% if $HasProjects %>
            <div class="portfolio_filters" data-reveal>
                <div class="portfolio_top">
                    <% if $StatusFilters %>
                        <div class="portfolio_status" role="group" aria-label="Nach Status filtern" data-filter="status">
                            <button type="button" class="portfolio_seg is-active" data-value="" aria-pressed="true">Alle</button>
                            <% loop $StatusFilters %>
                                <button type="button" class="portfolio_seg portfolio_seg--$Key" data-value="$Key" aria-pressed="false">$Title <span class="portfolio_count">$Count</span></button>
                            <% end_loop %>
                        </div>
                    <% end_if %>
                    <div class="portfolio_search" role="search">
                        <label class="visually-hidden" for="portfolio-search">Projekte durchsuchen</label>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        <input type="search" id="portfolio-search" placeholder="Projekte durchsuchen …" autocomplete="off" enterkeyhint="search" data-search>
                    </div>
                </div>
                    <% if $CategoryFilters %>
                        <div class="portfolio_cats" role="group" aria-label="Nach Kategorie filtern" data-filter="category">
                            <button type="button" class="chip is-active" data-value="" aria-pressed="true">Alle Kategorien</button>
                            <% loop $CategoryFilters %>
                                <button type="button" class="chip" data-value="$Key" aria-pressed="false">$Title</button>
                            <% end_loop %>
                        </div>
                    <% end_if %>
                    <% if $MemberFilters %>
                        <div class="portfolio_cats portfolio_members" role="group" aria-label="Nach beteiligtem Mitglied filtern" data-filter="member">
                            <button type="button" class="chip is-active" data-value="" aria-pressed="true">Alle Mitglieder</button>
                            <% loop $MemberFilters %>
                                <button type="button" class="chip chip--logo" data-value="$Key" aria-pressed="false">
                                    <% if $Logo %><% with $Logo.FitMax(96,48) %><img src="$URL" width="$Width" height="$Height" alt=""><% end_with %><% end_if %>
                                    $Title
                                </button>
                            <% end_loop %>
                        </div>
                    <% end_if %>
            </div>

            <p class="visually-hidden" aria-live="polite" data-portfolio-count></p>

            <div class="masonry portfolio_grid" data-module="masonry portfolio" data-endpoint="$Link(kacheln)" data-page-size="$PageSize" data-total="$PortfolioTotal" data-next="$PortfolioNext" aria-busy="false">
                <% loop $PortfolioCards %><% include ProjectCard %><% end_loop %>
            </div>

            <div class="portfolio_more" data-portfolio-more<% if not $PortfolioNext %> hidden<% end_if %>>
                <a class="button" href="$PortfolioMoreLink" rel="nofollow">Weitere Projekte laden</a>
            </div>

            <div class="portfolio_empty" data-portfolio-empty<% if $PortfolioTotal %> hidden<% end_if %>>
                <p>Für diese Auswahl gibt es (noch) keine Einträge.</p>
                <button type="button" class="chip" data-filter-reset>Filter und Suche zurücksetzen</button>
            </div>
        <% else %>
            <p class="portfolio_none"><% if $EmptyText %>$EmptyText<% else %>Hier entstehen gerade unsere ersten Projekte.<% end_if %></p>
        <% end_if %>
    </div>
</section>
