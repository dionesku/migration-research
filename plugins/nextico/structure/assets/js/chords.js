document.addEventListener("DOMContentLoaded", function() {
    if(typeof window.cmcharts !== 'undefined' && typeof window.cmcharts.chordsData !== 'undefined') {
        initRelationshipsChart(window.cmcharts.chordsData);
    }
});


function initRelationshipsChart(chordsData) {
    var chart = am4core.create("relationships-chart-container", am4charts.ChordDiagram);
    chart.data = chordsData;

    // chart.fontFamily = "'Montserrat', Roboto, Helvetica, sans-serif";
    // chart.fontSize = "12px";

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
    nodeTemplate.tooltipText = "{name}: {total}";

    var label = nodeTemplate.label;
    // label.disabled = true;
    label.relativeRotation = 90;
    // label.wrap = true;
    label.truncate = true;
    label.maxWidth = 150;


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


    let labelHS = label.states.create("hover");
    labelHS.properties.fillOpacity = 1;

    // link template
    var linkTemplate = chart.links.template;
    linkTemplate.strokeOpacity = 0;
    linkTemplate.fillOpacity = 0.15;
    linkTemplate.tooltipText = "{fromName} & {toName}: {value.value}";

    var hoverState = linkTemplate.states.create("hover");
    hoverState.properties.fillOpacity = 0.7;
    hoverState.properties.strokeOpacity = 0.7;


}