    <footer>
        <p>&copy; 2026 Talbani Mohammed. Built for the AI-Powered Exam Preparation Planner project.</p>
    </footer>

<script>
(function() {
    var months = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
    var dayNames = ['MO','TU','WE','TH','FR','SA','SU'];

    document.querySelectorAll('input[type="date"]').forEach(function(input) {
        var wrap = document.createElement('div');
        wrap.className = 'brutal-date-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var display = document.createElement('div');
        display.className = 'brutal-date-display';
        display.textContent = input.value ? formatDate(input.value) : '-- SELECT DATE --';
        wrap.appendChild(display);

        var cal = document.createElement('div');
        cal.className = 'brutal-cal';
        wrap.appendChild(cal);

        var now = new Date();
        var viewYear = now.getFullYear();
        var viewMonth = now.getMonth();

        if (input.value) {
            var parts = input.value.split('-');
            viewYear = parseInt(parts[0]);
            viewMonth = parseInt(parts[1]) - 1;
        }

        display.addEventListener('click', function(e) {
            e.stopPropagation();
            document.querySelectorAll('.brutal-cal.open').forEach(function(c) {
                if (c !== cal) c.classList.remove('open');
            });
            cal.classList.toggle('open');
            render();
        });

        document.addEventListener('click', function(e) {
            if (!wrap.contains(e.target)) cal.classList.remove('open');
        });

        function formatDate(iso) {
            var p = iso.split('-');
            return p[2] + ' ' + months[parseInt(p[1])-1] + ' ' + p[0];
        }

        function render() {
            cal.innerHTML = '';

            var header = document.createElement('div');
            header.className = 'brutal-cal-header';
            var prev = document.createElement('button');
            prev.type = 'button';
            prev.textContent = '<';
            prev.addEventListener('click', function(e) { e.stopPropagation(); viewMonth--; if(viewMonth<0){viewMonth=11;viewYear--;} render(); });
            var title = document.createElement('span');
            title.className = 'brutal-cal-title';
            title.textContent = months[viewMonth] + ' ' + viewYear;
            var next = document.createElement('button');
            next.type = 'button';
            next.textContent = '>';
            next.addEventListener('click', function(e) { e.stopPropagation(); viewMonth++; if(viewMonth>11){viewMonth=0;viewYear++;} render(); });
            header.appendChild(prev);
            header.appendChild(title);
            header.appendChild(next);
            cal.appendChild(header);

            var daysRow = document.createElement('div');
            daysRow.className = 'brutal-cal-days';
            dayNames.forEach(function(d) { var s = document.createElement('span'); s.textContent = d; daysRow.appendChild(s); });
            cal.appendChild(daysRow);

            var grid = document.createElement('div');
            grid.className = 'brutal-cal-grid';

            var first = new Date(viewYear, viewMonth, 1);
            var startDay = (first.getDay() + 6) % 7;
            var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            var today = new Date();

            for (var i = 0; i < startDay; i++) {
                var empty = document.createElement('div');
                empty.className = 'empty';
                grid.appendChild(empty);
            }

            for (var d = 1; d <= daysInMonth; d++) {
                var cell = document.createElement('div');
                cell.textContent = d;
                var iso = viewYear + '-' + String(viewMonth+1).padStart(2,'0') + '-' + String(d).padStart(2,'0');

                if (d === today.getDate() && viewMonth === today.getMonth() && viewYear === today.getFullYear()) {
                    cell.classList.add('today');
                }
                if (input.value === iso) {
                    cell.classList.add('selected');
                }

                (function(isoVal, dayNum) {
                    cell.addEventListener('click', function(e) {
                        e.stopPropagation();
                        input.value = isoVal;
                        display.textContent = formatDate(isoVal);
                        cal.classList.remove('open');
                        input.dispatchEvent(new Event('change', {bubbles:true}));
                    });
                })(iso, d);

                grid.appendChild(cell);
            }

            cal.appendChild(grid);

            var footer = document.createElement('div');
            footer.className = 'brutal-cal-footer';
            var clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.textContent = 'CLEAR';
            clearBtn.addEventListener('click', function(e) { e.stopPropagation(); input.value=''; display.textContent='-- SELECT DATE --'; cal.classList.remove('open'); });
            var todayBtn = document.createElement('button');
            todayBtn.type = 'button';
            todayBtn.textContent = 'TODAY';
            todayBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                var t = new Date();
                var iso = t.getFullYear()+'-'+String(t.getMonth()+1).padStart(2,'0')+'-'+String(t.getDate()).padStart(2,'0');
                input.value = iso;
                display.textContent = formatDate(iso);
                viewYear = t.getFullYear();
                viewMonth = t.getMonth();
                cal.classList.remove('open');
            });
            footer.appendChild(clearBtn);
            footer.appendChild(todayBtn);
            cal.appendChild(footer);
        }
    });
})();
</script>
</body>
</html>