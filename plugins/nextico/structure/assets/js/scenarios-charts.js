$(document).ready(function() {

    window.scenariosBarChart = null;
    initScenariosChartTabs();

    if(typeof scenariosViolinData !== 'undefined') {
        initViolinChart(scenariosViolinData, scenariosMinValue, scenariosMaxValue, scenariosList, scenariosConfig);
    }
    if(typeof scenariosBarsData !== 'undefined') {
        initColumnChart(scenariosBarsData, scenariosBarsOptions, selectedTypeVariableConfig);
    }
});

function initScenariosChartTabs() 
{
    $('#scenarios-results-holder a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var selectedTabId = $(e.target).attr('id').replace('-tab', '');
        
        if(selectedTabId != 'barcharts') {
            if(typeof scenariosBarChart !== 'undefined' && scenariosBarChart) {
                scenariosBarChart.dispose();
            }
            /** remove any previous violin chart */
            if($('#scenarios-violin-chart-holder').length) {
                $('#scenarios-violin-chart-holder').html('');

                if(typeof scenariosViolinData !== 'undefined') {
                    /** and init a new one */ 
                    initViolinChart(scenariosViolinData, scenariosMinValue, scenariosMaxValue, scenariosList, scenariosConfig);
                }
            }
            
        }
        else {
            initColumnChart(scenariosBarsData, scenariosBarsOptions, selectedTypeVariableConfig);
        }
    })
}

function initViolinChart(chartsData, minValue, maxValue, scenariosList, scenariosConfig) 
{
    
    var margin = {top: 10, right: 30, bottom: 30, left: 40},
        width = 740 - margin.left - margin.right,
        height = 500 - margin.top - margin.bottom;

    
    var svg = d3.select("#scenarios-violin-chart-holder")
    .append("svg")
        .attr("width", width + margin.left + margin.right)
        .attr("height", height + margin.top + margin.bottom)
    .append("g")
        .attr("transform",
            "translate(" + margin.left + "," + margin.top + ")");


    var y = d3.scaleLinear()
        .domain([ minValue, maxValue ])          
        .range([height, 0])
    svg.append("g").call( d3.axisLeft(y) )

    
    var x = d3.scaleBand()
        .range([ 0, width ])
        .domain(scenariosList)
        .padding(0.05)     
    svg.append("g")
        .attr("transform", "translate(0," + height + ")")
        .call(d3.axisBottom(x))
        .selectAll(".tick text")
        .call(wrapD3Text, x.bandwidth())


    var histogram = d3.histogram()
            .domain(y.domain())
            .thresholds(y.ticks(20))    
            .value(d => d)

    
    var sumstat = d3.nest()  
        .key(function(d) { return d.answer_scenario;})
        .rollup(function(d) {  
        input = d.map(function(g) { return g.answer_value;})   
        bins = histogram(input)  
        return(bins)
        })
        .entries(chartsData)

    
    var maxNum = 0
    for ( i in sumstat ){
        allBins = sumstat[i].value
        lengths = allBins.map(function(a){return a.length;})
        longuest = d3.max(lengths)
        if (longuest > maxNum) { maxNum = longuest }
    }


    var xNum = d3.scaleLinear()
        .range([0, x.bandwidth()])
        .domain([-maxNum,maxNum])

    
    var myColor = d3.scaleSequential()
        .interpolator(d3.interpolateInferno)
        .domain([minValue, maxValue])

    
    svg
        .selectAll("myViolin")
        .data(sumstat)
        .enter()        
        .append("g")
        .attr("transform", function(d){ return("translate(" + x(d.key) +" ,0)") } ) 
        .append("path")
            .datum(function(d){ return(d.value)})    
            .style("stroke", "none")
            .style("fill", function(d, i){ 
                return scenariosConfig[(i+1)].violinColor
            })
            
            .attr("d", d3.area()
                .x0( xNum(0) )
                .x1(function(d){ return(xNum(d.length)) } )
                .y(function(d){ return(y(d.x0)) } )
                .curve(d3.curveCatmullRom)   
            )

    var jitterWidth = 40
    svg
        .selectAll("indPoints")
        .data(chartsData)
        .enter()
        .append("circle")
        .attr("cx", function(d){return(x(d.answer_scenario) + x.bandwidth()/2 - Math.random()*jitterWidth )})
        .attr("cy", function(d){return(y(d.answer_value))})
        .attr("r", 5)
        .style("fill", function(d){ return(myColor(d.answer_value))})
        .attr("stroke", "white")



}

function wrapD3Text(text, width) {
  text.each(function() {
    var text = d3.select(this),
        words = text.text().split(/\s+/).reverse(),
        word,
        line = [],
        lineNumber = 0,
        lineHeight = 1.1, // ems
        y = text.attr("y"),
        dy = parseFloat(text.attr("dy")),
        tspan = text.text(null).append("tspan").attr("x", 0).attr("y", y).attr("dy", dy + "em")
    while (word = words.pop()) {
      line.push(word)
      tspan.text(line.join(" "))
      if (tspan.node().getComputedTextLength() > width) {
        line.pop()
        tspan.text(line.join(" "))
        line = [word]
        tspan = text.append("tspan").attr("x", 0).attr("y", y).attr("dy", `${++lineNumber * lineHeight + dy}em`).text(word)
      }
    }
  })
}

function initColumnChart(data, options, selectedTypeVariableConfig) {
    am4core.ready(function() {
        am4core.useTheme(am4themes_animated);

        var scenariosConfig = options.scenariosConfig;
        var chart = am4core.create("scenarios-bar-chart-holder", am4charts.XYChart);
        chart.numberFormatter.numberFormat = "#,###.##";

        chart.data = data;

        var categoryAxis = chart.xAxes.push(new am4charts.CategoryAxis());
            categoryAxis.dataFields.category = options.category;
            categoryAxis.renderer.opposite = false;
            categoryAxis.renderer.inversed = false;
            categoryAxis.renderer.grid.template.location = 0;
            categoryAxis.renderer.minGridDistance = 20;
            categoryAxis.renderer.labels.template.horizontalCenter = "middle";
            categoryAxis.renderer.labels.template.verticalCenter = "middle";
            categoryAxis.renderer.labels.template.wrap = true;
            categoryAxis.renderer.labels.template.maxWidth = 120;
            categoryAxis.tooltip.disabled = true;

        var valueAxis = chart.yAxes.push(new am4charts.ValueAxis());
        valueAxis.renderer.minHeight = 50;
        valueAxis.min = options.mediansMin;
        valueAxis.max = options.mediansMax;



        if(typeof selectedTypeVariableConfig.averageLineValue !== 'undefined') 
        {
            var range = valueAxis.axisRanges.create();
                range.value = selectedTypeVariableConfig.averageLineValue;
                range.grid.stroke = am4core.color("#000000");
                range.grid.strokeWidth = 3;
                range.grid.strokeOpacity = 1; 

                valueAxis.min = options.mediansMin > selectedTypeVariableConfig.averageLineValue ? selectedTypeVariableConfig.averageLineValue * 0.8 : options.mediansMin;
                valueAxis.max = options.mediansMax < selectedTypeVariableConfig.averageLineValue ? selectedTypeVariableConfig.averageLineValue * 1.1 : options.mediansMax;

                if(typeof selectedTypeVariableConfig.averageLineLabel !== 'undefined')
                {
                    range.label.inside = true;
                    range.label.text = selectedTypeVariableConfig.averageLineLabel;
                    range.label.fill = range.grid.stroke;
                    //range.label.align = "right";
                    range.label.verticalCenter = "bottom";
                }
                
        }
        

        // var trend = chart.series.push(new am4charts.LineSeries());
        //     trend.dataFields.valueY = "val";
        //     trend.dataFields.categoryX = options.category;
        //     trend.strokeWidth = 2
        //     trend.stroke = trend.fill = am4core.color("#c00");
        //     trend.data = data;
          
        //     var bullet = trend.bullets.push(new am4charts.CircleBullet());
        //     bullet.tooltipText = "{date}\n[bold font-size: 17px]value: {valueY}[/]";
        //     bullet.strokeWidth = 2;
        //     bullet.stroke = am4core.color("#fff")
        //     bullet.circle.fill = trend.stroke;
          
        //     var hoverState = bullet.states.create("hover");
        //     hoverState.properties.scale = 1.7;

        var series = chart.series.push(new am4charts.ColumnSeries());
            series.sequencedInterpolation = true;
            series.dataFields.valueY = "val";
            series.dataFields.categoryX = options.category;
            series.tooltipText = "[bold]{categoryX}:[/] {valueY}";
            series.columns.template.strokeWidth = 0;
            series.tooltip.pointerOrientation = "vertical";
            series.columns.template.column.cornerRadiusTopLeft = 15;
            series.columns.template.column.cornerRadiusTopRight = 15;
            series.columns.template.column.fillOpacity = 0.7;

        var hoverState = series.columns.template.column.states.create("hover");
            hoverState.properties.cornerRadiusTopLeft = 5;
            hoverState.properties.cornerRadiusTopRight = 5;
            hoverState.properties.fillOpacity = 1;

        series.columns.template.adapter.add("fill", function(fill, target) {
            return scenariosConfig[target.dataItem.index+1].violinColor;
        });

        chart.cursor = new am4charts.XYCursor();

        window.scenariosBarChart = chart;

        

    }); 

    
}