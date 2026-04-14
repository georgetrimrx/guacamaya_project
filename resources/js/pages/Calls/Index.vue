<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import moment from 'moment';
import _ from 'lodash';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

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
    agent_email: string;
    tags: string[] | string;
    cost: number;
    formatted_duration: string;
    created_at: string;
    updated_at: string;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Calls', href: '/calls' },
        ],
    },
});

const props = defineProps<{
    calls: Call[];
}>();

const search = ref('');
const sortField = ref('started_at');
const sortDirection = ref<'asc' | 'desc'>('desc');

watch(search, (val) => {
    console.log('Search changed to:', val, 'filtering', props.calls.length, 'records');
}, { immediate: true });

watch(() => props.calls, (newCalls) => {
    console.log('Calls prop updated, count:', newCalls.length);
}, { deep: true });

function formatDate(dateStr: string): string {
    return moment(dateStr).format('MMMM Do YYYY, h:mm:ss a');
}

function formatShortDate(dateStr: string): string {
    return moment(dateStr).format('MMM D, YYYY HH:mm');
}

function formatPhone(phone: string): string {
    if (!phone) return '';
    const cleaned = phone.replace(/\D/g, '');
    if (cleaned.length === 11) {
        return `+${cleaned[0]} (${cleaned.slice(1, 4)}) ${cleaned.slice(4, 7)}-${cleaned.slice(7)}`;
    }
    if (cleaned.length === 10) {
        return `(${cleaned.slice(0, 3)}) ${cleaned.slice(3, 6)}-${cleaned.slice(6)}`;
    }
    return phone;
}

function formatDuration(seconds: number): string {
    return moment.utc(Number(seconds) * 1000).format('HH:mm:ss');
}

function formatCost(cost: number): string {
    return `$${parseFloat(String(cost)).toFixed(4)}`;
}

function parseTags(tags: string[] | string): string[] {
    if (Array.isArray(tags)) return tags;
    try {
        return JSON.parse(tags) ?? [];
    } catch {
        return [];
    }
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

function getDirectionColor(direction: string): string {
    return direction === 'inbound'
        ? 'bg-blue-100 text-blue-800'
        : 'bg-orange-100 text-orange-800';
}

const filteredCalls = computed(() => {
    let result = [...props.calls];

    if (search.value) {
        const term = search.value.toLowerCase();
        result = result.filter((call) => {
            return (
                _.includes(call.caller_name.toLowerCase(), term) ||
                _.includes(call.caller_phone.toLowerCase(), term) ||
                _.includes(call.receiver_name.toLowerCase(), term) ||
                _.includes(call.receiver_phone.toLowerCase(), term) ||
                _.includes(call.direction.toLowerCase(), term) ||
                _.includes(call.status.toLowerCase(), term) ||
                _.includes(call.agent_name.toLowerCase(), term) ||
                _.includes((call.notes || '').toLowerCase(), term) ||
                _.includes(String(call.cost), term)
            );
        });
    }

    result.sort((a, b) => {
        const aVal = a[sortField.value as keyof Call] ?? '';
        const bVal = b[sortField.value as keyof Call] ?? '';
        if (sortDirection.value === 'asc') {
            return String(aVal).localeCompare(String(bVal));
        }
        return String(bVal).localeCompare(String(aVal));
    });

    return result;
});

const totalCalls = computed(() => filteredCalls.value.length);
const totalDuration = computed(() => {
    let sum = 0;
    for (const call of filteredCalls.value) {
        sum += Number(call.duration);
    }
    return sum;
});
const averageDuration = computed(() => {
    return totalCalls.value > 0 ? totalDuration.value / totalCalls.value : 0;
});
const totalCost = computed(() => {
    let sum = 0;
    for (const call of filteredCalls.value) {
        sum += parseFloat(String(call.cost));
    }
    return sum;
});

function toggleSort(field: string) {
    if (sortField.value === field) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortDirection.value = 'asc';
    }
}

function deleteCall(id: number) {
    if (confirm('Are you sure you want to delete this call?')) {
        router.delete(`/calls/${id}`);
    }
}
</script>

<template>
    <Head title="Calls" />

    <div class="p-6">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">Calls</h1>
            <Link href="/calls/create">
                <Button>New Call</Button>
            </Link>
        </div>

        <div class="mb-4 grid grid-cols-4 gap-4">
            <div class="rounded-lg border p-4">
                <p class="text-sm text-gray-500">Total Calls</p>
                <p class="text-2xl font-bold">{{ totalCalls }}</p>
            </div>
            <div class="rounded-lg border p-4">
                <p class="text-sm text-gray-500">Total Duration</p>
                <p class="text-2xl font-bold">{{ formatDuration(totalDuration) }}</p>
            </div>
            <div class="rounded-lg border p-4">
                <p class="text-sm text-gray-500">Avg Duration</p>
                <p class="text-2xl font-bold">{{ formatDuration(Math.round(averageDuration)) }}</p>
            </div>
            <div class="rounded-lg border p-4">
                <p class="text-sm text-gray-500">Total Cost</p>
                <p class="text-2xl font-bold">{{ formatCost(totalCost) }}</p>
            </div>
        </div>

        <div class="mb-4">
            <Input
                v-model="search"
                placeholder="Search calls..."
                class="max-w-sm"
            />
        </div>

        <div class="rounded-lg border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="cursor-pointer" @click="toggleSort('id')">ID</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('caller_name')">Caller</TableHead>
                        <TableHead>Caller Phone</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('receiver_name')">Receiver</TableHead>
                        <TableHead>Receiver Phone</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('direction')">Direction</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('status')">Status</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('duration')">Duration</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('started_at')">Started At</TableHead>
                        <TableHead>Agent</TableHead>
                        <TableHead class="cursor-pointer" @click="toggleSort('cost')">Cost</TableHead>
                        <TableHead>Tags</TableHead>
                        <TableHead>Actions</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="call in filteredCalls" :key="call.id">
                        <TableCell>{{ call.id }}</TableCell>
                        <TableCell>{{ call.caller_name }}</TableCell>
                        <TableCell>{{ formatPhone(call.caller_phone) }}</TableCell>
                        <TableCell>{{ call.receiver_name }}</TableCell>
                        <TableCell>{{ formatPhone(call.receiver_phone) }}</TableCell>
                        <TableCell>
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-medium', getDirectionColor(call.direction)]">
                                {{ call.direction }}
                            </span>
                        </TableCell>
                        <TableCell>
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-medium', getStatusColor(call.status)]">
                                {{ call.status }}
                            </span>
                        </TableCell>
                        <TableCell>{{ formatDuration(call.duration) }}</TableCell>
                        <TableCell>{{ formatShortDate(call.started_at) }}</TableCell>
                        <TableCell>{{ call.agent_name }}</TableCell>
                        <TableCell>{{ formatCost(call.cost) }}</TableCell>
                        <TableCell>
                            <div class="flex flex-wrap gap-1">
                                <Badge v-for="tag in parseTags(call.tags)" :key="tag" variant="secondary" class="text-xs">
                                    {{ tag }}
                                </Badge>
                            </div>
                        </TableCell>
                        <TableCell>
                            <div class="flex gap-2">
                                <Link :href="`/calls/${call.id}`">
                                    <Button variant="outline" size="sm">View</Button>
                                </Link>
                                <Link :href="`/calls/${call.id}/edit`">
                                    <Button variant="outline" size="sm">Edit</Button>
                                </Link>
                                <Button variant="destructive" size="sm" @click="deleteCall(call.id)">Delete</Button>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>

        <div class="mt-4 text-sm text-gray-500">
            Showing {{ filteredCalls.length }} of {{ props.calls.length }} calls
            | Last updated: {{ formatDate(new Date().toISOString()) }}
        </div>
    </div>
</template>
