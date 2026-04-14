<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import moment from 'moment';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface Agent {
    id: number;
    name: string;
    email: string;
}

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
    tags: string[];
    cost: number;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Calls', href: '/calls' },
            { title: 'Edit Call', href: '#' },
        ],
    },
});

const props = defineProps<{
    call: Call;
    agents: Agent[];
}>();

const form = useForm({
    caller_name: props.call.caller_name,
    caller_phone: props.call.caller_phone,
    receiver_name: props.call.receiver_name,
    receiver_phone: props.call.receiver_phone,
    direction: props.call.direction,
    status: props.call.status,
    duration: props.call.duration,
    started_at: props.call.started_at ? moment(props.call.started_at).format('YYYY-MM-DDTHH:mm') : '',
    ended_at: props.call.ended_at ? moment(props.call.ended_at).format('YYYY-MM-DDTHH:mm') : '',
    notes: props.call.notes || '',
    recording_url: props.call.recording_url || '',
    agent_id: String(props.call.agent_id || ''),
    tags: Array.isArray(props.call.tags) ? props.call.tags.join(', ') : '',
    cost: props.call.cost,
});

function submit() {
    const data = {
        ...form.data(),
        tags: JSON.stringify(form.tags.split(',').map((t: string) => t.trim()).filter(Boolean)),
    };

    router.put(`/calls/${props.call.id}`, data);
}
</script>

<template>
    <Head :title="`Edit Call #${props.call.id}`" />

    <div class="mx-auto max-w-2xl p-6">
        <h1 class="mb-6 text-2xl font-bold">Edit Call #{{ props.call.id }}</h1>

        <form @submit.prevent="submit" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <Label for="caller_name">Caller Name</Label>
                    <Input id="caller_name" v-model="form.caller_name" required />
                </div>
                <div>
                    <Label for="caller_phone">Caller Phone</Label>
                    <Input id="caller_phone" v-model="form.caller_phone" required />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <Label for="receiver_name">Receiver Name</Label>
                    <Input id="receiver_name" v-model="form.receiver_name" required />
                </div>
                <div>
                    <Label for="receiver_phone">Receiver Phone</Label>
                    <Input id="receiver_phone" v-model="form.receiver_phone" required />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <Label for="direction">Direction</Label>
                    <Select v-model="form.direction">
                        <SelectTrigger>
                            <SelectValue placeholder="Select direction" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="inbound">Inbound</SelectItem>
                            <SelectItem value="outbound">Outbound</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div>
                    <Label for="status">Status</Label>
                    <Select v-model="form.status">
                        <SelectTrigger>
                            <SelectValue placeholder="Select status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="completed">Completed</SelectItem>
                            <SelectItem value="missed">Missed</SelectItem>
                            <SelectItem value="voicemail">Voicemail</SelectItem>
                            <SelectItem value="failed">Failed</SelectItem>
                            <SelectItem value="busy">Busy</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <Label for="duration">Duration (seconds)</Label>
                    <Input id="duration" v-model.number="form.duration" type="number" min="0" />
                </div>
                <div>
                    <Label for="cost">Cost</Label>
                    <Input id="cost" v-model.number="form.cost" type="number" step="0.0001" min="0" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <Label for="started_at">Started At</Label>
                    <Input id="started_at" v-model="form.started_at" type="datetime-local" />
                </div>
                <div>
                    <Label for="ended_at">Ended At</Label>
                    <Input id="ended_at" v-model="form.ended_at" type="datetime-local" />
                </div>
            </div>

            <div>
                <Label for="agent_id">Agent</Label>
                <Select v-model="form.agent_id">
                    <SelectTrigger>
                        <SelectValue placeholder="Select agent" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="agent in props.agents" :key="agent.id" :value="String(agent.id)">
                            {{ agent.name }} ({{ agent.email }})
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div>
                <Label for="tags">Tags (comma separated)</Label>
                <Input id="tags" v-model="form.tags" placeholder="urgent, follow-up, support" />
            </div>

            <div>
                <Label for="notes">Notes</Label>
                <Textarea id="notes" v-model="form.notes" rows="3" />
            </div>

            <div>
                <Label for="recording_url">Recording URL</Label>
                <Input id="recording_url" v-model="form.recording_url" type="url" />
            </div>

            <div class="flex gap-4">
                <Button type="submit" :disabled="form.processing">Update Call</Button>
                <Button variant="outline" type="button" @click="router.visit(`/calls/${props.call.id}`)">Cancel</Button>
            </div>
        </form>
    </div>
</template>
