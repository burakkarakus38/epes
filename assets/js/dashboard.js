document.addEventListener('DOMContentLoaded', function () {

    // --- Bar Chart (Department Performance) ---
    var ctxBar = document.getElementById('adminChart');
    if (ctxBar && window.deptData) {

        // Generate dynamic colors based on number of deps
        var bgColors = [];
        var borderColors = [];
        var baseColors = [
            '54, 162, 235', // Blue
            '75, 192, 192', // Teal
            '255, 206, 86', // Yellow
            '255, 99, 132', // Red
            '153, 102, 255', // Purple
            '255, 159, 64'  // Orange
        ];

        for (var i = 0; i < window.deptData.labels.length; i++) {
            var color = baseColors[i % baseColors.length];
            bgColors.push('rgba(' + color + ', 0.6)');
            borderColors.push('rgba(' + color + ', 1)');
        }

        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: window.deptData.labels,
                datasets: [{
                    label: 'Avg Goal Progress (%)',
                    data: window.deptData.scores,
                    backgroundColor: bgColors,
                    borderColor: borderColors,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Progress %'
                        }
                    }
                }
            }
        });
    }

    // --- Pie Chart (Goal Status) ---
    var ctxPie = document.getElementById('goalPieChart');
    if (ctxPie && window.goalStats) {

        function getChartTextColor() {
            return document.documentElement.classList.contains('dark-mode') ? '#e0e0e0' : '#666';
        }

        var goalChart = new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'In Progress', 'Completed'],
                datasets: [{
                    data: [
                        window.goalStats.pending,
                        window.goalStats.in_progress,
                        window.goalStats.completed
                    ],
                    backgroundColor: [
                        '#ffc107', // Yellow (Pending)
                        '#0d6efd', // Blue (In Progress)
                        '#198754'  // Green (Completed)
                    ],
                    hoverOffset: 4,
                    borderWidth: 0 // Cleaner look
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: getChartTextColor()
                        }
                    }
                }
            }
        });

        // Dynamic Dark Mode Update
        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.attributeName === 'class') {
                    // Update chart text color
                    if (goalChart.options.plugins.legend) {
                        goalChart.options.plugins.legend.labels.color = getChartTextColor();
                    }
                    goalChart.update();
                }
            });
        });

        observer.observe(document.documentElement, {
            attributes: true
        });
    }
});
