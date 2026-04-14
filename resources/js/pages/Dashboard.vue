<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, computed, watch } from 'vue';
import moment from 'moment';
import _ from 'lodash';
import { Chart, registerables } from 'chart.js';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';

Chart.register(...registerables);

interface Call {
    id: number;
    caller_name: string;
    caller_phone: string;
    receiver_name: string;
    receiver_phone: string;
    direction: string;
    status: string;
    duration: number;
    started_at: string;
    ended_at: string;
    notes: string;
    recording_url: string;
    agent_id: number;
    agent_name: string;
    tags: string[];
    cost: number;
    created_at: string;
    updated_at: string;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
        ],
    },
});

const props = defineProps<{
    totalCalls: number;
    inboundCount: number;
    outboundCount: number;
    averageDuration: number;
    totalCost: number;
    statusBreakdown: Array<{ status: string; count: number; color: string }>;
    directionBreakdown: Array<{ direction: string; count: number }>;
    agentStats: Array<{
        name: string;
        total_calls: number;
        completed: number;
        missed: number;
        avg_duration: number;
        total_cost: number;
    }>;
    dailyVolume: Array<{ date: string; calls: number; cost: number }>;
    hourlyDistribution: Array<{ hour: string; calls: number }>;
    recentCalls: Call[];
}>();

const statusChartRef = ref<HTMLCanvasElement | null>(null);
const directionChartRef = ref<HTMLCanvasElement | null>(null);
const dailyVolumeChartRef = ref<HTMLCanvasElement | null>(null);
const hourlyChartRef = ref<HTMLCanvasElement | null>(null);
const agentChartRef = ref<HTMLCanvasElement | null>(null);
const costChartRef = ref<HTMLCanvasElement | null>(null);

const clientTotalCalls = computed(() => props.recentCalls.length);
const clientInbound = computed(() => props.recentCalls.filter(c => c.direction === 'inbound').length);
const clientOutbound = computed(() => props.recentCalls.filter(c => c.direction === 'outbound').length);
const clientAvgDuration = computed(() => {
    const total = props.recentCalls.reduce((s, c) => s + Number(c.duration), 0);
    return props.recentCalls.length > 0 ? total / props.recentCalls.length : 0;
});
const clientTotalCost = computed(() => {
    return props.recentCalls.reduce((s, c) => s + parseFloat(String(c.cost)), 0);
});

const formattedRecentCalls = computed(() => {
    return props.recentCalls.map(call => ({
        ...call,
        formattedDate: moment(call.started_at).format('MMMM Do YYYY, h:mm:ss a'),
        formattedDuration: moment.utc(Number(call.duration) * 1000).format('HH:mm:ss'),
        formattedCost: `$${parseFloat(String(call.cost)).toFixed(4)}`,
        timeAgo: moment(call.started_at).fromNow(),
    }));
});

watch(() => props.recentCalls, (newCalls) => {
    console.log('Recent calls updated:', newCalls.length);
    createAllCharts();
}, { deep: true });

let chartInstances: Chart[] = [];

function createAllCharts() {
    chartInstances.forEach(c => c.destroy());
    chartInstances = [];

    if (statusChartRef.value) {
        chartInstances.push(new Chart(statusChartRef.value, {
            type: 'pie',
            data: {
                labels: props.statusBreakdown.map(s => s.status),
                datasets: [{
                    data: props.statusBreakdown.map(s => s.count),
                    backgroundColor: props.statusBreakdown.map(s => s.color),
                }],
            },
            options: {
                responsive: true,
                animation: { duration: 2000, easing: 'easeInOutBounce' },
                plugins: { legend: { position: 'bottom' } },
            },
        }));
    }

    if (directionChartRef.value) {
        chartInstances.push(new Chart(directionChartRef.value, {
            type: 'doughnut',
            data: {
                labels: props.directionBreakdown.map(d => d.direction),
                datasets: [{
                    data: props.directionBreakdown.map(d => d.count),
                    backgroundColor: ['#3b82f6', '#f97316'],
                }],
            },
            options: {
                responsive: true,
                animation: { duration: 2000 },
                plugins: { legend: { position: 'bottom' } },
            },
        }));
    }

    if (dailyVolumeChartRef.value) {
        chartInstances.push(new Chart(dailyVolumeChartRef.value, {
            type: 'line',
            data: {
                labels: props.dailyVolume.map(d => d.date),
                datasets: [
                    {
                        label: 'Calls',
                        data: props.dailyVolume.map(d => d.calls),
                        borderColor: '#3b82f6',
                        pointRadius: 6,
                        pointHoverRadius: 10,
                        fill: false,
                    },
                    {
                        label: 'Cost ($)',
                        data: props.dailyVolume.map(d => d.cost),
                        borderColor: '#ef4444',
                        pointRadius: 6,
                        pointHoverRadius: 10,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                animation: { duration: 2000 },
            },
        }));
    }

    if (hourlyChartRef.value) {
        chartInstances.push(new Chart(hourlyChartRef.value, {
            type: 'bar',
            data: {
                labels: props.hourlyDistribution.map(h => h.hour),
                datasets: [{
                    label: 'Calls per Hour',
                    data: props.hourlyDistribution.map(h => h.calls),
                    backgroundColor: '#8b5cf6',
                }],
            },
            options: {
                responsive: true,
                animation: { duration: 2000 },
            },
        }));
    }

    if (agentChartRef.value) {
        chartInstances.push(new Chart(agentChartRef.value, {
            type: 'bar',
            data: {
                labels: props.agentStats.map(a => a.name),
                datasets: [
                    { label: 'Total', data: props.agentStats.map(a => a.total_calls), backgroundColor: '#3b82f6' },
                    { label: 'Completed', data: props.agentStats.map(a => a.completed), backgroundColor: '#22c55e' },
                    { label: 'Missed', data: props.agentStats.map(a => a.missed), backgroundColor: '#ef4444' },
                ],
            },
            options: {
                responsive: true,
                animation: { duration: 2000 },
            },
        }));
    }

    if (costChartRef.value) {
        chartInstances.push(new Chart(costChartRef.value, {
            type: 'scatter',
            data: {
                datasets: [{
                    label: 'Duration vs Cost',
                    data: props.recentCalls.map(c => ({
                        x: Number(c.duration),
                        y: parseFloat(String(c.cost)),
                    })),
                    pointRadius: 4,
                    pointHoverRadius: 8,
                    backgroundColor: 'rgba(59, 130, 246, 0.5)',
                }],
            },
            options: {
                responsive: true,
                animation: { duration: 3000 },
                scales: {
                    x: { title: { display: true, text: 'Duration (seconds)' } },
                    y: { title: { display: true, text: 'Cost ($)' } },
                },
            },
        }));
    }
}

onMounted(() => {
    createAllCharts();
});

function formatDuration(seconds: number): string {
    return moment.utc(Number(seconds) * 1000).format('HH:mm:ss');
}

function getStatusColor(status: string): string {
    const colors: Record<string, string> = {
        completed: 'bg-green-100 text-green-800',
        missed: 'bg-red-100 text-red-800',
        voicemail: 'bg-yellow-100 text-yellow-800',
        failed: 'bg-gray-100 text-gray-800',
        busy: 'bg-purple-100 text-purple-800',
    };
    return colors[status] || 'bg-gray-100 text-gray-800';
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="p-6">
        <h1 class="mb-6 text-2xl font-bold">Dashboard</h1>

        <!-- KPI Cards -->
        <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-gray-500">Total Calls</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold">{{ props.totalCalls }}</p>
                    <p class="text-xs text-gray-400">Client: {{ clientTotalCalls }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-gray-500">Inbound</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold text-blue-600">{{ props.inboundCount }}</p>
                    <p class="text-xs text-gray-400">Client: {{ clientInbound }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-gray-500">Outbound</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold text-orange-600">{{ props.outboundCount }}</p>
                    <p class="text-xs text-gray-400">Client: {{ clientOutbound }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-gray-500">Avg Duration</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold">{{ formatDuration(Math.round(props.averageDuration)) }}</p>
                    <p class="text-xs text-gray-400">Client: {{ formatDuration(Math.round(clientAvgDuration)) }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-gray-500">Total Cost</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold">${{ props.totalCost.toFixed(2) }}</p>
                    <p class="text-xs text-gray-400">Client: ${{ clientTotalCost.toFixed(2) }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-gray-500">Agents</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-bold">{{ props.agentStats.length }}</p>
                </CardContent>
            </Card>
        </div>

        <!-- Charts Grid -->
        <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Status Breakdown</CardTitle>
                </CardHeader>
                <CardContent>
                    <canvas ref="statusChartRef"></canvas>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Direction Breakdown</CardTitle>
                </CardHeader>
                <CardContent>
                    <canvas ref="directionChartRef"></canvas>
                </CardContent>
            </Card>
        </div>

        <Card class="mb-6">
            <CardHeader>
                <CardTitle>Daily Call Volume (Last 30 Days)</CardTitle>
            </CardHeader>
            <CardContent>
                <canvas ref="dailyVolumeChartRef"></canvas>
            </CardContent>
        </Card>

        <div class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Hourly Distribution</CardTitle>
                </CardHeader>
                <CardContent>
                    <canvas ref="hourlyChartRef"></canvas>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Agent Performance</CardTitle>
                </CardHeader>
                <CardContent>
                    <canvas ref="agentChartRef"></canvas>
                </CardContent>
            </Card>
        </div>

        <Card class="mb-6">
            <CardHeader>
                <CardTitle>Duration vs Cost (All Calls)</CardTitle>
            </CardHeader>
            <CardContent>
                <canvas ref="costChartRef"></canvas>
            </CardContent>
        </Card>

        <!-- Agent Stats Table -->
        <Card class="mb-6">
            <CardHeader>
                <CardTitle>Agent Statistics</CardTitle>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Agent</TableHead>
                            <TableHead>Total Calls</TableHead>
                            <TableHead>Completed</TableHead>
                            <TableHead>Missed</TableHead>
                            <TableHead>Avg Duration</TableHead>
                            <TableHead>Total Cost</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="agent in props.agentStats" :key="agent.name">
                            <TableCell class="font-medium">{{ agent.name }}</TableCell>
                            <TableCell>{{ agent.total_calls }}</TableCell>
                            <TableCell class="text-green-600">{{ agent.completed }}</TableCell>
                            <TableCell class="text-red-600">{{ agent.missed }}</TableCell>
                            <TableCell>{{ formatDuration(Math.round(agent.avg_duration)) }}</TableCell>
                            <TableCell>${{ agent.total_cost.toFixed(2) }}</TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </CardContent>
        </Card>

        <!-- Recent Calls (ALL 5000) -->
        <Card>
            <CardHeader>
                <CardTitle>All Calls</CardTitle>
            </CardHeader>
            <CardContent>
                <div v-show="true">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>ID</TableHead>
                                <TableHead>Caller</TableHead>
                                <TableHead>Receiver</TableHead>
                                <TableHead>Direction</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Duration</TableHead>
                                <TableHead>Date</TableHead>
                                <TableHead>Time Ago</TableHead>
                                <TableHead>Agent</TableHead>
                                <TableHead>Cost</TableHead>
                                <TableHead>Tags</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="call in formattedRecentCalls" :key="call.id">
                                <TableCell>{{ call.id }}</TableCell>
                                <TableCell>{{ call.caller_name }}</TableCell>
                                <TableCell>{{ call.receiver_name }}</TableCell>
                                <TableCell>
                                    <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-medium', call.direction === 'inbound' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800']">
                                        {{ call.direction }}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-medium', getStatusColor(call.status)]">
                                        {{ call.status }}
                                    </span>
                                </TableCell>
                                <TableCell>{{ call.formattedDuration }}</TableCell>
                                <TableCell>{{ call.formattedDate }}</TableCell>
                                <TableCell>{{ call.timeAgo }}</TableCell>
                                <TableCell>{{ call.agent_name }}</TableCell>
                                <TableCell>{{ call.formattedCost }}</TableCell>
                                <TableCell>
                                    <div class="flex flex-wrap gap-1">
                                        <Badge v-for="tag in (Array.isArray(call.tags) ? call.tags : [])" :key="tag" variant="secondary" class="text-xs">
                                            {{ tag }}
                                        </Badge>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
