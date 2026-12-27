</main>
<script>
var sb = document.getElementById('sidebar'), ov = document.getElementById('overlay'),
    drop = document.getElementById('adminDrop');
function toggleMenu(){ sb.classList.toggle('open'); ov.classList.toggle('open'); }
document.getElementById('menuBtn').onclick = toggleMenu;
ov.onclick = toggleMenu;
document.getElementById('adminBtn').onclick = function (ev) { ev.stopPropagation(); drop.classList.toggle('open'); };
document.addEventListener('click', function () { drop.classList.remove('open'); });
</script>
</body>
</html>