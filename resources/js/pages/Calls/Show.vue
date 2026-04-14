<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import moment from 'moment';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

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
    tags: string[];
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
            { title: 'Call Details', href: '#' },
        ],
    },
});

const props = defineProps<{
    call: Call;
}>();

function formatDate(dateStr: string): string {
    return moment(dateStr).format('MMMM Do YYYY, h:mm:ss a');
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

function formatCost(cost: number): string {
    return `$${parseFloat(String(cost)).toFixed(4)}`;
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

function deleteCall() {
    if (confirm('Are you sure you want to delete this call?')) {
        router.delete(`/calls/${props.call.id}`);
    }
}
</script>

<template>
    <Head :title="`Call #${props.call.id}`" />

    <div class="mx-auto max-w-3xl p-6">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">Call #{{ props.call.id }}</h1>
            <div class="flex gap-2">
                <Link :href="`/calls/${props.call.id}/edit`">
                    <Button variant="outline">Edit</Button>
                </Link>
                <Button variant="destructive" @click="deleteCall">Delete</Button>
                <Link href="/calls">
                    <Button variant="outline">Back to List</Button>
                </Link>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Caller Information</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2">
                    <div>
                        <span class="text-sm text-gray-500">Name:</span>
                        <p class="font-medium">{{ props.call.caller_name }}</p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Phone:</span>
                        <p class="font-medium">{{ formatPhone(props.call.caller_phone) }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Receiver Information</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2">
                    <div>
                        <span class="text-sm text-gray-500">Name:</span>
                        <p class="font-medium">{{ props.call.receiver_name }}</p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Phone:</span>
                        <p class="font-medium">{{ formatPhone(props.call.receiver_phone) }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Call Details</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2">
                    <div>
                        <span class="text-sm text-gray-500">Direction:</span>
                        <p>
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-medium', props.call.direction === 'inbound' ? 'bg-blue-100 text-blue-800' : 'bg-orange-100 text-orange-800']">
                                {{ props.call.direction }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Status:</span>
                        <p>
                            <span :class="['inline-flex rounded-full px-2 py-1 text-xs font-medium', getStatusColor(props.call.status)]">
                                {{ props.call.status }}
                            </span>
                        </p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Duration:</span>
                        <p class="font-medium">{{ props.call.formatted_duration }}</p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Cost:</span>
                        <p class="font-medium">{{ formatCost(props.call.cost) }}</p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Timing & Agent</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2">
                    <div>
                        <span class="text-sm text-gray-500">Started At:</span>
                        <p class="font-medium">{{ formatDate(props.call.started_at) }}</p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Ended At:</span>
                        <p class="font-medium">{{ props.call.ended_at ? formatDate(props.call.ended_at) : 'N/A' }}</p>
                    </div>
                    <div>
                        <span class="text-sm text-gray-500">Agent:</span>
                        <p class="font-medium">{{ props.call.agent_name }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card class="mt-6" v-if="props.call.tags && props.call.tags.length > 0">
            <CardHeader>
                <CardTitle>Tags</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="flex flex-wrap gap-2">
                    <Badge v-for="tag in props.call.tags" :key="tag" variant="secondary">
                        {{ tag }}
                    </Badge>
                </div>
            </CardContent>
        </Card>

        <Card class="mt-6" v-if="props.call.notes">
            <CardHeader>
                <CardTitle>Notes</CardTitle>
            </CardHeader>
            <CardContent>
                <p class="whitespace-pre-wrap">{{ props.call.notes }}</p>
            </CardContent>
        </Card>

        <Card class="mt-6" v-if="props.call.recording_url">
            <CardHeader>
                <CardTitle>Recording</CardTitle>
            </CardHeader>
            <CardContent>
                <a :href="props.call.recording_url" target="_blank" class="text-blue-600 hover:underline">
                    {{ props.call.recording_url }}
                </a>
            </CardContent>
        </Card>

        <div class="mt-6 text-sm text-gray-500">
            <p>Created: {{ formatDate(props.call.created_at) }}</p>
            <p>Updated: {{ formatDate(props.call.updated_at) }}</p>
        </div>
    </div>
</template>
