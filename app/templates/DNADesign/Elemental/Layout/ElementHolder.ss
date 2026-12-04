<%-- Überschreibt das Elemental-Standard-Template: ergänzt Hintergrund-Stil, Scroll-Animation, Partikel und Designelement --%>
<div class="element $SimpleClassName.LowerCase section-style--$SectionStyle<% if $StyleVariant %> $StyleVariant<% end_if %><% if $ExtraClass %> $ExtraClass<% end_if %>" id="$Anchor"<% if $Animation && $Animation != "none" %> data-animate="$Animation"<% end_if %>>
    <% if $ShowParticles %>
        <canvas class="particles element_particles" data-module="particles" aria-hidden="true"></canvas>
    <% end_if %>
    <% if $ShowMotif %>
        <div class="element_motif" data-float="-0.3"><% include Motif %></div>
    <% end_if %>
    $Element
</div>
