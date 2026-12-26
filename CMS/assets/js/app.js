document.addEventListener('DOMContentLoaded', () => {
    const menuToggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    }

    if (typeof Chart !== 'undefined') {
        const feeCanvas = document.getElementById('feeChart');
        if (feeCanvas) {
            const feeLabels = JSON.parse(feeCanvas.dataset.labels || '[]');
            const feeValues = JSON.parse(feeCanvas.dataset.values || '[]');
            new Chart(feeCanvas, {
                type: 'line',
                data: {
                    labels: feeLabels.length ? feeLabels : ['No data'],
                    datasets: [{label:'Fee collection',data:feeLabels.length ? feeValues : [0],borderColor:'#3A55A5',backgroundColor:'rgba(58,85,165,.10)',fill:true,tension:.35,borderWidth:3,pointRadius:3,pointBackgroundColor:'#3A55A5'}]
                },
                options: {responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:'#EEF1F7'},ticks:{callback:(v)=>'Rs. '+v}},x:{grid:{display:false}}}}
            });
        }
        const attendanceCanvas = document.getElementById('attendanceChart');
        if (attendanceCanvas) {
            const present = parseFloat(attendanceCanvas.closest('.donut-wrap').querySelector('.donut-center strong').textContent) || 0;
            new Chart(attendanceCanvas,{type:'doughnut',data:{labels:['Present','Absent'],datasets:[{data:[present,100-present],backgroundColor:['#3A55A5','#E8ECF4'],borderWidth:0,cutout:'78%'}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}}}});
        }
    }
    const studentDialog = document.getElementById('studentDialog');
    document.getElementById('openStudentForm')?.addEventListener('click', () => studentDialog?.showModal());
    document.querySelectorAll('.close-dialog').forEach(button => button.addEventListener('click', () => studentDialog?.close()));
    const searchInput = document.querySelector('.global-search input');
    if (searchInput) {
        let timer;
        let box = document.createElement('div');
        box.className = 'search-results';
        searchInput.parentElement.appendChild(box);
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            const value = searchInput.value.trim();
            if (value.length < 2) { box.innerHTML = ''; box.classList.remove('open'); return; }
            timer = setTimeout(async () => {
                try {
                    const base = document.documentElement.dataset.base || '';
                    const response = await fetch(base + '/api/global_search.php?q=' + encodeURIComponent(value));
                    const data = await response.json();
                    box.innerHTML = data.results.length ? data.results.map(r =>
                        `<a href="${r.url}"><strong>${r.label}</strong><small>${r.meta}</small></a>`
                    ).join('') : '<span>No matching records</span>';
                    box.classList.add('open');
                } catch (_) {
                    box.innerHTML = '<span>Search unavailable</span>';
                    box.classList.add('open');
                }
            }, 250);
        });
    }
});
