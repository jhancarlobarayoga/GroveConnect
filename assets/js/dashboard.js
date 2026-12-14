// Dashboard charts use the data passed from PHP and MySQL.
var dataElement = document.getElementById('dashboard-data');

if (dataElement) {
    var chartData = {};
    try {
        chartData = JSON.parse(dataElement.textContent);
    } catch (error) {
        chartData = {};
    }

    function clearChart(element) {
        while (element.firstChild) element.removeChild(element.firstChild);
    }

    function noRecords(element) {
        clearChart(element);
        var note = document.createElement('p');
        note.className = 'chart-note';
        note.textContent = 'No records yet.';
        element.appendChild(note);
    }

    function svgNode(name, attributes) {
        var node = document.createElementNS('http://www.w3.org/2000/svg', name);
        for (var key in attributes) node.setAttribute(key, attributes[key]);
        return node;
    }

    function showComments(element, rows) {
        clearChart(element);
        if (!rows || !rows.length) return noRecords(element);
        var chart = document.createElement('div');
        chart.className = 'bubble-chart';
        var max = 1;
        for (var i = 0; i < rows.length; i++) max = Math.max(max, Number(rows[i].value) || 0);
        for (var j = 0; j < rows.length; j++) {
            var bubble = document.createElement('div');
            var label = document.createElement('span');
            var count = document.createElement('strong');
            var text = rows[j].label || 'Complaint';
            var value = Number(rows[j].value) || 0;
            bubble.className = 'comment-bubble';
            bubble.style.setProperty('--bubble-size', (48 + Math.round(value / max * 55)) + 'px');
            bubble.title = text + ': ' + value + ' comments';
            label.textContent = text.length > 27 ? text.substring(0, 24) + '...' : text;
            count.textContent = value;
            bubble.appendChild(label);
            bubble.appendChild(count);
            chart.appendChild(bubble);
        }
        element.appendChild(chart);
    }

    function showStatus(element, status) {
        clearChart(element);
        var labels = ['Unread', 'Read', 'Ongoing', 'Resolved'];
        var palette = ['#c7f296', '#94e7a8', '#51d2bb', '#116985'];
        var values = [];
        var total = 0;
        for (var i = 0; i < labels.length; i++) {
            var value = Number(status && status[labels[i]]) || 0;
            values.push(value);
            total += value;
        }

        var stops = [];
        var start = 0;
        for (var j = 0; j < values.length; j++) {
            var end = total ? start + values[j] / total * 100 : 0;
            stops.push(palette[j] + ' ' + start + '% ' + end + '%');
            start = end;
        }

        var wrap = document.createElement('div');
        var pie = document.createElement('div');
        var legend = document.createElement('ul');
        wrap.className = 'status-pie-wrap';
        pie.className = 'status-pie';
        pie.setAttribute('role', 'img');
        pie.setAttribute('aria-label', 'Complaints by status');
        pie.style.background = total ? 'conic-gradient(' + stops.join(',') + ')' : '#e5eeee';
        legend.className = 'status-legend';
        wrap.appendChild(pie);

        for (var k = 0; k < labels.length; k++) {
            var item = document.createElement('li');
            var swatch = document.createElement('span');
            swatch.className = 'legend-color';
            swatch.style.background = palette[k];
            item.appendChild(swatch);
            item.appendChild(document.createTextNode(labels[k] + ' ' + values[k]));
            legend.appendChild(item);
        }
        wrap.appendChild(legend);
        element.appendChild(wrap);
    }

    function showHorizontalBars(element, rows) {
        clearChart(element);
        if (!rows || !rows.length) return noRecords(element);
        var chart = document.createElement('div');
        chart.className = 'horizontal-chart';
        var max = 1;
        for (var i = 0; i < rows.length; i++) max = Math.max(max, Number(rows[i].value) || 0);
        for (var j = 0; j < rows.length; j++) {
            var row = document.createElement('div');
            var label = document.createElement('div');
            var track = document.createElement('div');
            var bar = document.createElement('div');
            var value = Number(rows[j].value) || 0;
            var number = document.createElement('div');
            row.className = 'horizontal-bar-row';
            label.className = 'horizontal-bar-label';
            track.className = 'horizontal-bar-track';
            bar.className = 'horizontal-bar-fill';
            number.className = 'horizontal-bar-value';
            label.textContent = rows[j].label || '';
            bar.style.width = (value / max * 100) + '%';
            number.textContent = value;
            track.appendChild(bar);
            row.appendChild(label);
            row.appendChild(track);
            row.appendChild(number);
            chart.appendChild(row);
        }
        element.appendChild(chart);
    }

    function showCategoryBars(element, rows) {
        clearChart(element);
        if (!rows || !rows.length) return noRecords(element);
        var max = 1;
        for (var i = 0; i < rows.length; i++) max = Math.max(max, Number(rows[i].value) || 0);
        var chart = document.createElement('div');
        chart.className = 'vertical-chart';
        for (var j = 0; j < rows.length; j++) {
            var item = document.createElement('div');
            var number = document.createElement('span');
            var bar = document.createElement('div');
            var label = document.createElement('div');
            var value = Number(rows[j].value) || 0;
            item.className = 'vertical-bar-item';
            number.className = 'vertical-bar-value';
            bar.className = 'vertical-bar-fill';
            label.className = 'vertical-bar-label';
            number.textContent = value;
            bar.style.height = Math.max(2, value / max * 100) + '%';
            label.textContent = rows[j].label || '';
            item.appendChild(number);
            item.appendChild(bar);
            item.appendChild(label);
            chart.appendChild(item);
        }
        element.appendChild(chart);
    }

    function showActivityTiles(element, rows) {
        clearChart(element);
        if (!rows || !rows.length) return noRecords(element);
        var tiles = document.createElement('div');
        tiles.className = 'activity-tiles';
        for (var i = 0; i < rows.length; i++) {
            var tile = document.createElement('div');
            var label = document.createElement('span');
            var count = document.createElement('strong');
            var value = Number(rows[i].value) || 0;
            tile.className = 'activity-tile';
            tile.style.flexGrow = Math.max(1, value);
            tile.title = (rows[i].label || '') + ': ' + value;
            label.textContent = rows[i].label || '';
            count.textContent = value;
            tile.appendChild(label);
            tile.appendChild(count);
            tiles.appendChild(tile);
        }
        element.appendChild(tiles);
    }

    function showWeeklyLine(element, series) {
        clearChart(element);
        if (!series || series.has_data === false || !series.labels || !series.labels.length) {
            return noRecords(element);
        }
        var values = series.values || [];
        if (!values.length || !values.some(function (value) { return Number(value) > 0; })) {
            return noRecords(element);
        }
        var width = 720, height = 180, left = 28, right = 12, top = 18, bottom = 35;
        var plotWidth = width - left - right;
        var plotHeight = height - top - bottom;
        var max = 1;
        for (var i = 0; i < series.labels.length; i++) max = Math.max(max, Number(values[i]) || 0);
        var svg = svgNode('svg', {viewBox:'0 0 ' + width + ' ' + height, class:'weekly-chart', role:'img', 'aria-label':'Weekly trend'});

        for (var g = 0; g < 3; g++) {
            var yGrid = top + (plotHeight / 2) * g;
            svg.appendChild(svgNode('line', {x1:left, y1:yGrid, x2:width-right, y2:yGrid, class:'weekly-grid-line'}));
        }

        var points = [];
        for (var j = 0; j < series.labels.length; j++) {
            var value = Number(values[j]) || 0;
            var x = series.labels.length === 1 ? left + plotWidth / 2 : left + (plotWidth / (series.labels.length - 1)) * j;
            var y = top + plotHeight - (value / max * plotHeight);
            points.push(x + ',' + y);
            var dot = svgNode('circle', {cx:x, cy:y, r:3.3, class:'weekly-point'});
            svg.appendChild(dot);
            var valueLabel = svgNode('text', {x:x, y:Math.max(11, y - 8), 'text-anchor':'middle', class:'weekly-value'});
            valueLabel.textContent = value;
            svg.appendChild(valueLabel);
            if (j % 2 === 0 || j === series.labels.length - 1) {
                var weekLabel = svgNode('text', {x:x, y:height - 10, 'text-anchor':'middle'});
                weekLabel.textContent = series.labels[j];
                svg.appendChild(weekLabel);
            }
        }
        svg.appendChild(svgNode('polyline', {points:points.join(' '), class:'weekly-line'}));
        element.appendChild(svg);
    }

    var charts = document.querySelectorAll('[data-chart]');
    for (var c = 0; c < charts.length; c++) {
        var name = charts[c].getAttribute('data-chart');
        if (name === 'comments') showComments(charts[c], chartData.comments);
        else if (name === 'status') showStatus(charts[c], chartData.status);
        else if (name === 'engagement') showHorizontalBars(charts[c], chartData.engagement);
        else if (name === 'activities') showActivityTiles(charts[c], chartData.activities);
        else if (name === 'category') showCategoryBars(charts[c], chartData.categories);
        else if (name === 'complaint-weeks') showWeeklyLine(charts[c], chartData.complaint_weeks);
        else if (name === 'activity-weeks') showWeeklyLine(charts[c], chartData.activity_weeks);
        else noRecords(charts[c]);
    }
}
