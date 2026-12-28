import type { ComponentDoc } from "./types";
import { Chart } from "@particle-academy/react-fancy";

const sparkData = [12, 15, 14, 18, 22, 19, 25, 28, 32, 30, 35, 40];
const barData = [
    { label: "Q1", value: 24 },
    { label: "Q2", value: 38 },
    { label: "Q3", value: 31 },
    { label: "Q4", value: 47 },
];
const donutData = [
    { label: "Active", value: 62, color: "#8b5cf6" },
    { label: "Draft", value: 24, color: "#f59e0b" },
    { label: "Archived", value: 14, color: "#71717a" },
];
const days = Array.from({ length: 30 }, (_, i) => `2026-11-${String(i + 1).padStart(2, "0")}`);
const dailyData = days.map((label, i) => ({ label, value: 20 + ((i * 7) % 23) }));

export const chartDoc: ComponentDoc = {
    intro: (
        <p>
            Light SVG charts — no dependency on Apache ECharts. <code>Chart</code> is a
            namespace exposing <code>Bar</code>, <code>HorizontalBar</code>,
            <code>StackedBar</code>, <code>Line</code>, <code>Area</code>, <code>Pie</code>,
            <code>Donut</code>, <code>Sparkline</code>. For full ECharts power, use
            <code>fancy-echarts</code> instead.
        </p>
    ),
    examples: [
        {
            name: "Sparkline",
            description: "Tiny inline trend — perfect for table cells or KPI tiles.",
            render: () => (
                <div className="flex items-center gap-3">
                    <Chart.Sparkline data={sparkData} width={120} height={32} />
                    <Chart.Sparkline data={[40, 38, 41, 32, 28, 22, 20, 15]} width={120} height={32} color="#ef4444" />
                    <Chart.Sparkline data={[10, 12, 18, 22, 30, 28, 35, 42]} width={120} height={32} color="#22c55e" />
                </div>
            ),
            code: `<Chart.Sparkline data={[12, 15, 14, 18, 22, 19, 25, 28, 32]} width={120} height={32} />
<Chart.Sparkline data={[40, 38, 41, 32, 28, 22, 20, 15]} color="#ef4444" />
<Chart.Sparkline data={[10, 12, 18, 22, 30, 28, 35, 42]} color="#22c55e" />

// Scale from zero (react-fancy 5.51.0+): activity per minute, never idle
<Chart.Sparkline data={perMinute} min={0} />`,
        },
        {
            name: "Bar",
            description: "Categorical bars. Pass `data` as `{ label, value, color? }[]`.",
            render: () => (
                <Chart.Bar data={barData} height={180} showValues />
            ),
            code: `<Chart.Bar
    data={[
        { label: "Q1", value: 24 },
        { label: "Q2", value: 38 },
        { label: "Q3", value: 31 },
        { label: "Q4", value: 47 },
    ]}
    height={180}
    showValues
/>`,
        },
        {
            name: "Long x-axis",
            description:
                "Thirty daily bars. `xLabelInterval` picks which labels draw (a number shows every Nth; `\"auto\"`, the default, thins them so none overlap), and `xTickFormat` shortens the drawn tick (`\"date-short\"` gives `MM-DD`, or pass `(label, index) => string`). The tooltip and screen-reader labels keep the full date. Since react-fancy 6.26.1.",
            render: () => (
                <div className="flex flex-col gap-4">
                    <Chart.Bar data={dailyData} height={180} xTickFormat="date-short" />
                    <Chart.Line
                        labels={days}
                        series={[{ label: "Signups", data: dailyData.map((d) => d.value), color: "#8b5cf6" }]}
                        height={180}
                        xLabelInterval={7}
                        xTickFormat={(label: string) => label.slice(8)}
                    />
                </div>
            ),
            code: `// labels are "2026-11-01" … "2026-11-30"
<Chart.Bar data={daily} height={180} xTickFormat="date-short" />

<Chart.Line
    labels={days}
    series={[{ label: "Signups", data: counts }]}
    height={180}
    xLabelInterval={7}
    xTickFormat={(label) => label.slice(8)}
/>`,
        },
        {
            name: "Missing values",
            description:
                "`null` is a value you do not have: the bar is left out and the line breaks. It is never drawn as 0. `valueLabels` changes or translates the words shown and read aloud for it.",
            render: () => (
                <div className="flex flex-col gap-4">
                    <Chart.Bar
                        data={[
                            { label: "T1", value: 24 },
                            { label: "T2", value: 38 },
                            { label: "T3", value: null },
                            { label: "T4", value: 47 },
                        ]}
                        height={180}
                        showValues
                        valueLabels={{ missing: "s. o.", noValue: "sin valor", incomplete: "incompleto" }}
                    />
                    <Chart.Line
                        labels={["Jan", "Feb", "Mar", "Apr", "May", "Jun"]}
                        series={[{ label: "Signups", data: [12, 18, null, 28, 35, 42], color: "#8b5cf6" }]}
                        height={180}
                        showDots
                    />
                </div>
            ),
            code: `// Since react-fancy 6.36.0
<Chart.Bar
    data={[
        { label: "T1", value: 24 },
        { label: "T2", value: 38 },
        { label: "T3", value: null },
        { label: "T4", value: 47 },
    ]}
    showValues
    valueLabels={{ missing: "s. o.", noValue: "sin valor", incomplete: "incompleto" }}
/>

<Chart.Line
    labels={["Jan", "Feb", "Mar", "Apr", "May", "Jun"]}
    series={[{ label: "Signups", data: [12, 18, null, 28, 35, 42] }]}
    showDots
/>`,
        },
        {
            name: "Donut",
            description: "Categorical share. `data` is the same shape as `Chart.Bar`.",
            render: () => (
                <Chart.Donut data={donutData} size={160} showLegend />
            ),
            code: `<Chart.Donut
    data={[
        { label: "Active", value: 62, color: "#8b5cf6" },
        { label: "Draft", value: 24, color: "#f59e0b" },
        { label: "Archived", value: 14, color: "#71717a" },
    ]}
    size={160}
    showLegend
/>`,
        },
        {
            name: "Line",
            description: "Multi-series time series. `labels` are x-axis values; `series` is an array of `{ label, data[], color? }`.",
            render: () => (
                <Chart.Line
                    labels={["Jan", "Feb", "Mar", "Apr", "May", "Jun"]}
                    series={[
                        { label: "Free", data: [12, 18, 22, 28, 35, 42], color: "#8b5cf6" },
                        { label: "Pro", data: [4, 6, 10, 16, 24, 30], color: "#22c55e" },
                    ]}
                    height={180}
                    showDots
                />
            ),
            code: `<Chart.Line
    labels={["Jan", "Feb", "Mar", "Apr", "May", "Jun"]}
    series={[
        { label: "Free", data: [12, 18, 22, 28, 35, 42], color: "#8b5cf6" },
        { label: "Pro", data: [4, 6, 10, 16, 24, 30], color: "#22c55e" },
    ]}
    height={180}
    showDots
/>`,
        },
        {
            name: "Area",
            description: "Same shape as Line, filled under the curve.",
            render: () => (
                <Chart.Area
                    labels={["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"]}
                    series={[{ label: "Visits", data: [120, 180, 240, 200, 260, 320, 380], color: "#8b5cf6" }]}
                    height={180}
                    fillOpacity={0.25}
                />
            ),
            code: `<Chart.Area
    labels={["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"]}
    series={[{ label: "Visits", data: [120, 180, 240, 200, 260, 320, 380], color: "#8b5cf6" }]}
    height={180}
    fillOpacity={0.25}
/>`,
        },
    ],
    props: [
        { name: "Chart.Sparkline", type: "—", default: "—", description: "Tiny inline chart. Props: `data: number[]`, `width`, `height`, `color`, `min`. `min` (since 5.51.0) is the value the bottom edge stands for; default is the data's own minimum. `min={0}` scales from zero like `Chart.Line` / `Chart.Bar`, so a busy-but-quiet point does not sit on the floor." },
        { name: "Chart.Bar", type: "—", default: "—", description: "Categorical bars. Props: `data: { label, value, color? }[]`, `height`, `showValues`." },
        { name: "Chart.HorizontalBar", type: "—", default: "—", description: "Same data shape as `Chart.Bar`, rotated 90°." },
        { name: "Chart.StackedBar", type: "—", default: "—", description: "Multi-series bars. Props: `labels`, `series`, plus common chart options." },
        { name: "Chart.Line", type: "—", default: "—", description: "Multi-series time series. Props: `labels`, `series`, `curve`, `showDots`, `fill`, `fillOpacity`." },
        { name: "Chart.Area", type: "—", default: "—", description: "Filled line chart. Same props as `Chart.Line` minus `fill`." },
        { name: "Chart.Pie", type: "—", default: "—", description: "Categorical share. Props: `data: { label, value, color? }[]`, `size`, `showLabels`, `tooltip`." },
        { name: "Chart.Donut", type: "—", default: "—", description: "Pie with a hole. Props: `data`, `size`, `strokeWidth`, `showLegend`." },
    ],
    notes: (
        <p className="text-xs text-zinc-600 dark:text-zinc-300">
            <strong>Common props:</strong> <code>height</code>, <code>xAxis</code>, <code>yAxis</code>,
            <code>grid</code>, <code>tooltip</code>, <code>animate</code>, <code>responsive</code>, and on
            every chart with a category x-axis <code>xLabelInterval</code> and <code>xTickFormat</code>.
            Every chart takes <code>valueLabels</code>, the words for a missing value.
            For richer charts (3D, geo, large datasets), use <code>@particle-academy/fancy-echarts</code>.
        </p>
    ),
};
