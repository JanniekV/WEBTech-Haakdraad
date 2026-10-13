<!-- Sluit de main pagina weer die geopend was in de header  -->
 <?php
// $basis wordt gezet door de pagina die dit bestand invoegt ('../' in een submap, anders leeg).
// Deze regel zorgt dat footer.php ook werkt als dat een keer niet is gebeurd.
$basis = $basis ?? '';
?>
</main>
</main>

<svg class="schulprand" viewBox="0 0 1200 40" preserveAspectRatio="none" aria-hidden="true">
    <!-- M0,0 — Move to: begin het tekenpotlood op punt (x=0, y=0), zonder te tekenen. -->
    <!-- Q30,40 60,0 — Quadratic Bézier curve: teken een gebogen lijn naar het punt (60, 0), waarbij (30, 40) het "controlepunt" is dat de kromming bepaalt. Omdat het controlepunt (y=40) veel lager ligt dan het start- en eindpunt (y=0), buigt de lijn eerst naar beneden en weer terug omhoog.-->
    <!-- L1200,0 L0,0 — Line to: rechte lijnen terug naar (1200, 0) en dan naar (0, 0), om de vorm te sluiten tot een dichte vlakke figuur (in plaats van alleen een golvende lijn). -->
    <!-- Z — sluit het pad af (verbindt het eindpunt weer met het beginpunt). -->
    <path d="M0,0 Q30,40 60,0 Q90,40 120,0 Q150,40 180,0 Q210,40 240,0 Q270,40 300,0 Q330,40 360,0 Q390,40 420,0 Q450,40 480,0 Q510,40 540,0 Q570,40 600,0 Q630,40 660,0 Q690,40 720,0 Q750,40 780,0 Q810,40 840,0 Q870,40 900,0 Q930,40 960,0 Q990,40 1020,0 Q1050,40 1080,0 Q1110,40 1140,0 Q1170,40 1200,0 L1200,0 L0,0 Z" fill="#2B2A28"/>
</svg>

<footer class="site-footer">
    <p>Haakdraad — bijhouden wat er van bol tot patroon groeit.</p>
</footer>

<!-- Laad het script in aan het einde van de pagina, zodat de HTML eerst wordt ingeladen en daarna pas het script. Dit voorkomt dat het script probeert elementen te manipuleren die nog niet bestaan. -->
<script src="<?= $basis ?>assets/js/script.js"></script>
</body>
</html>
