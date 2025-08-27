console.log('charts.js loaded');

document.addEventListener("DOMContentLoaded", function() {

    // initBarChart(window.cmcharts.years);
    // initDocumentTypeChart(window.cmcharts.chartDocumentsTypes);
    // initPublishersChart(window.cmcharts.chartPublishers);
    // initGeographyChart(window.cmcharts.chartGeography);
    // initTopicsChart(window.cmcharts.chartTopics);

    initChartTabs();

    if (typeof window.cmcharts !== 'undefined') 
    {
        initBarChart(window.cmcharts.years);
        initDocumentTypeChart(window.cmcharts.chartDocumentsTypes);
        initPublishersChart(window.cmcharts.chartPublishers);
        initGeographyChart(window.cmcharts.chartGeography);
        initTopicsChart(window.cmcharts.chartTopics);
    }
});

function initChartTabs() 
{
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        //console.log(e.target, e.relatedTarget);
        $('#chartsSelectedTab').val($(this).attr("aria-controls"));
    })
}

function initBarChart(data) {
    am4core.ready(function() {
        // Themes begin
        am4core.useTheme(am4themes_animated);
        // Themes end


        // Create chart instance
        var chart = am4core.create("years-chart-container", am4charts.XYChart);
        chart.numberFormatter.numberFormat = "#.";

        // Add data
        chart.data = data;

        // Create axes
        var categoryAxis = chart.yAxes.push(new am4charts.CategoryAxis());
        categoryAxis.dataFields.category = "year";
        categoryAxis.renderer.inversed = true;
        categoryAxis.renderer.grid.template.location = 0;
        categoryAxis.renderer.minGridDistance = 20;
        categoryAxis.renderer.labels.template.horizontalCenter = "right";
        categoryAxis.renderer.labels.template.verticalCenter = "middle";
        categoryAxis.renderer.labels.numberFormat = '####';
        categoryAxis.tooltip.disabled = true;
        categoryAxis.renderer.minHeight = 110;

        var valueAxis = chart.xAxes.push(new am4charts.ValueAxis());
        valueAxis.renderer.opposite = true;
        valueAxis.renderer.minWidth = 50;

        // Create series
        var series = chart.series.push(new am4charts.ColumnSeries());
        series.sequencedInterpolation = true;
        series.dataFields.valueX = "number";
        series.dataFields.categoryY = "year";
        series.tooltipText = "[bold]{year}:[/] {valueX}";
        series.columns.template.strokeWidth = 0;

        series.tooltip.pointerOrientation = "vertical";

        series.columns.template.column.cornerRadiusTopRight = 5;
        series.columns.template.column.cornerRadiusBottomRight = 5;
        series.columns.template.column.fillOpacity = 0.8;

        // on hover, make corner radiuses bigger
        var hoverState = series.columns.template.column.states.create("hover");
        hoverState.properties.cornerRadiusTopRight = 0;
        hoverState.properties.cornerRadiusBottomRight = 0;
        hoverState.properties.fillOpacity = 1;

        series.columns.template.adapter.add("fill", function(fill, target) {
            return chart.colors.getIndex(target.dataItem.index);
        });

        // Cursor
        chart.cursor = new am4charts.XYCursor();

    }); // end am4core.ready()
}

function initDocumentTypeChart(data) {
    am4core.ready(function() {

        // Themes begin
        am4core.useTheme(am4themes_animated);
        // Themes end

        // Create chart
        var chart = am4core.create("documents-chart-container", am4charts.PieChart);
        chart.hiddenState.properties.opacity = 0; // this creates initial fade-in

        chart.data = data;

        var series = chart.series.push(new am4charts.PieSeries());
        series.dataFields.value = "figure";
        //series.dataFields.radiusValue = "figure";
        series.dataFields.category = "type";
        series.slices.template.cornerRadius = 2;
        series.colors.step = 4;
        series.labels.template.text = "{category}";
        series.labels.template.radius = am4core.percent(-5);

        //added empty core
        chart.innerRadius = am4core.percent(30);

        series.hiddenState.properties.endAngle = -90;

        chart.legend = new am4charts.Legend();


    }); // end am4core.ready()
}

function initPublishersChart(data) {
    am4core.ready(function() {
        // Themes begin
        am4core.useTheme(am4themes_animated);
        // Themes end

        // Create chart instance
        var chart = am4core.create("publishers-chart-container", am4charts.XYChart);
        chart.numberFormatter.numberFormat = "#.";

        // Add data
        chart.data = data;

        // Create axes
        var categoryAxis = chart.yAxes.push(new am4charts.CategoryAxis());
        categoryAxis.dataFields.category = "name";
        categoryAxis.renderer.inversed = true;
        categoryAxis.renderer.grid.template.location = 0;
        categoryAxis.renderer.minGridDistance = 30;
        categoryAxis.renderer.labels.template.horizontalCenter = "right";
        categoryAxis.renderer.labels.template.verticalCenter = "middle";
        categoryAxis.renderer.labels.template.truncate  = true;
        categoryAxis.renderer.labels.template.maxWidth  = 150;
        categoryAxis.tooltip.disabled = true;
        categoryAxis.renderer.minHeight = 110;

        var valueAxis = chart.xAxes.push(new am4charts.ValueAxis());
        valueAxis.renderer.opposite = true;
        valueAxis.renderer.minWidth = 50;

        // Create series
        var series = chart.series.push(new am4charts.ColumnSeries());
        series.sequencedInterpolation = true;
        series.dataFields.valueX = "figure";
        series.dataFields.categoryY = "name";
        series.tooltipText = "[bold]{name}:[/] {valueX}";
        series.columns.template.strokeWidth = 0;

        series.tooltip.pointerOrientation = "vertical";

        series.columns.template.column.cornerRadiusTopRight = 5;
        series.columns.template.column.cornerRadiusBottomRight = 5;
        series.columns.template.column.fillOpacity = 0.8;

        // on hover, make corner radiuses bigger
        var hoverState = series.columns.template.column.states.create("hover");
        hoverState.properties.cornerRadiusTopRight = 0;
        hoverState.properties.cornerRadiusBottomRight = 0;
        hoverState.properties.fillOpacity = 1;

        series.columns.template.adapter.add("fill", function(fill, target) {
            return chart.colors.getIndex(target.dataItem.index);
        });

        // Cursor
        chart.cursor = new am4charts.XYCursor();

    }); // end am4core.ready()
}

function initTopicsChart(data) {

    var chart = am4core.create("packed-circle-chart-container", am4plugins_forceDirected.ForceDirectedTree);
    var series = chart.series.push(new am4plugins_forceDirected.ForceDirectedSeries());

    chart.background.fill = '#f0f9fc';
    chart.background.opacity = 0.8;

    series.data = data;
    series.dataFields.value = "size";
    series.dataFields.name = "name";
    series.dataFields.children = "children";

    // Add labels
    series.nodes.template.label.text = "{name}";
    series.nodes.template.label.hideOversized = true;
    series.nodes.template.label.truncate = true;

    series.nodes.template.tooltipText = "{name} ({value})";

    series.links.template.strokeOpacity = 0;
    series.links.template.distance = 1;

    // series.fontSize = 12;
    series.minRadius = 30;
    series.maxRadius = 150;
    series.fontSize = 10;
    series.manyBodyStrength = -5;
    series.maxLevels = 1;
}

function initGeographyChart(data) {
    am4core.ready(function() {

        // Themes begin
        am4core.useTheme(am4themes_animated);
        // Themes end

        // Create map instance
        var chart = am4core.create("geography-chart-container", am4maps.MapChart);

        // Set map definition
        chart.geodata = am4geodata_worldHigh;

        // Set projection
        chart.projection = new am4maps.projections.Mercator();

        // Export
        chart.exporting.menu = new am4core.ExportMenu();

        // Zoom control
        chart.zoomControl = new am4maps.ZoomControl();

        var homeButton = new am4core.Button();
        homeButton.events.on("hit", function() {
            chart.homeZoomLevel = 1;
            chart.goHome();
        });

        homeButton.icon = new am4core.Sprite();
        homeButton.padding(7, 5, 7, 5);
        homeButton.width = 30;
        homeButton.icon.path = "M16,8 L14,8 L14,16 L10,16 L10,10 L6,10 L6,16 L2,16 L2,8 L0,8 L8,0 L16,8 Z M16,8";
        homeButton.marginBottom = 10;
        homeButton.parent = chart.zoomControl;
        homeButton.insertBefore(chart.zoomControl.plusButton);

        // Center on the groups by default
        // chart.homeZoomLevel = 1;
        chart.homeZoomLevel = data.home_zoom_level;
        // chart.homeGeoPoint = { longitude: 23, latitude: 45 };
        chart.homeGeoPoint = { longitude: data.home_geo_point_lon, latitude: data.home_geo_point_lat };

        var polygonSeries = new am4maps.MapPolygonSeries();
        polygonSeries.useGeodata = true;
        polygonSeries.exclude = ["AQ"];
        polygonSeries.include = [];

        data.countries.forEach(function(country) {
            polygonSeries.include.push(country.id);
            // country.color = am4core.color(country.colour);
        });
        polygonSeries.data = data.countries;

        // Configure series
        var polygonTemplate = polygonSeries.mapPolygons.template;
        polygonTemplate.tooltipText = "{title}: {customData}"; 
        polygonTemplate.propertyFields.fill = "colour";

        // Create hover state and set alternative fill color
        var hs = polygonTemplate.states.create("hover");
        hs.properties.fill = am4core.color("#c3d1db");

        // The rest of the world.
        var worldSeries = chart.series.push(new am4maps.MapPolygonSeries());
        worldSeries.name = "world";
        worldSeries.useGeodata = true;
        worldSeries.exclude = polygonSeries.exclude;
        worldSeries.fillOpacity = 0.4;
        // polygonTemplate.fill = am4core.color("#74B266");
        worldSeries.hiddenInLegend = true;
        worldSeries.mapPolygons.template.nonScalingStroke = true;

        chart.series.push(polygonSeries);

        if(data.countries.length) {
            /* Add legend */
            var legend = new am4maps.Legend();
            legend.parent = chart.chartContainer;
            legend.background.fill = am4core.color("#000");
            legend.background.fillOpacity = 0.05;
            legend.width = 150;
            legend.position = "left";
            legend.valign = "bottom";

            legend.padding(5, 10, 5, 10);
            legend.data = data.legend;
            legend.itemContainers.template.clickable = false;
            legend.itemContainers.template.focusable = false;
            legend.labels.template.adapter.add("text", (label, target, key) => {
                return label + " items";
            });
            var markerTemplate = legend.markers.template;
            markerTemplate.width = 10;
            markerTemplate.height = 10;

            legend.itemContainers.template.paddingTop = 2;
            legend.itemContainers.template.paddingBottom = 2;

            // var legendTitle = legend.createChild(am4core.Label);
            // legendTitle.text = "Legend";
        }
    }); // end am4core.ready()
}

function initRelationshipsChart() {
    var chart = am4core.create("relationships-chart-container", am4charts.ChordDiagram);
    chart.data = [
        { "from": "A", "to": "D", "value": 10 },
        { "from": "B", "to": "D", "value": 8 },
        { "from": "B", "to": "E", "value": 4 },
        { "from": "B", "to": "C", "value": 2 },
        { "from": "C", "to": "E", "value": 14 },
        { "from": "E", "to": "D", "value": 8 },
        { "from": "C", "to": "A", "value": 4 },
        { "from": "G", "to": "A", "value": 7 },
        { "from": "D", "to": "B", "value": 1 }
    ];

    chart.dataFields.fromName = "from";
    chart.dataFields.toName = "to";
    chart.dataFields.value = "value";

    chart.innerRadius = -15;

    chart.nodePadding = 0.5;
    chart.minNodeSize = 0.01;
    chart.startAngle = 80;
    chart.endAngle = chart.startAngle + 360;
    chart.sortBy = "value";
    chart.fontSize = 10;

    var nodeTemplate = chart.nodes.template;
    nodeTemplate.readerTitle = "Click to show/hide or drag to rearrange";
    nodeTemplate.showSystemTooltip = true;
    // nodeTemplate.propertyFields.fill = "color";
    nodeTemplate.tooltipText = "{name}'s overlappings: {total}";

    // when rolled over the node, make all the links rolled-over
    nodeTemplate.events.on("over", function(event) {
        var node = event.target;
        node.outgoingDataItems.each(function(dataItem) {
            if(dataItem.toNode){
                dataItem.link.isHover = true;
                dataItem.toNode.label.isHover = true;
            }
        });
        node.incomingDataItems.each(function(dataItem) {
            if(dataItem.fromNode){
                dataItem.link.isHover = true;
                dataItem.fromNode.label.isHover = true;
            }
        });

        node.label.isHover = true;
    });

    // when rolled out from the node, make all the links rolled-out
    nodeTemplate.events.on("out", function(event) {
        var node = event.target;
        node.outgoingDataItems.each(function(dataItem) {
            if(dataItem.toNode){
                dataItem.link.isHover = false;
                dataItem.toNode.label.isHover = false;
            }
        });
        node.incomingDataItems.each(function(dataItem) {
            if(dataItem.fromNode){
                dataItem.link.isHover = false;
                dataItem.fromNode.label.isHover = false;
            }
        });

        node.label.isHover = false;
    });

    var label = nodeTemplate.label;
    label.relativeRotation = 90;

    label.fillOpacity = 0.4;
    let labelHS = label.states.create("hover");
    labelHS.properties.fillOpacity = 1;

    // link template
    var linkTemplate = chart.links.template;
    linkTemplate.strokeOpacity = 0;
    linkTemplate.fillOpacity = 0.15;
    linkTemplate.tooltipText = "{fromName} & {toName}:{value.value}";

    var hoverState = linkTemplate.states.create("hover");
    hoverState.properties.fillOpacity = 0.7;
    hoverState.properties.strokeOpacity = 0.7;
}