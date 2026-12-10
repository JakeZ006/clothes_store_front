<script setup>
import PickProgress from '@/components/picking/PickProgress.vue';
import { dateTime } from '@/lib/picking';

// A pick list's number, who's picking it, when it started and finished (or was cancelled),
// and how far through it is.
defineProps({
    pickList: { type: Object, required: true },
    pickedCount: { type: Number, required: true },
    isComplete: { type: Boolean, required: true },
    isCancelled: { type: Boolean, required: true },
});
</script>

<template>
    <header>
        <h1 class="page-title">Pick list #{{ pickList.id }}</h1>
        <dl class="meta">
            <div>
                <dt>Picker</dt>
                <dd>{{ pickList.picker_name }}</dd>
            </div>
            <div>
                <dt>Started</dt>
                <dd>{{ dateTime(pickList.created_at) }}</dd>
            </div>
            <div v-if="isCancelled">
                <dt>Cancelled</dt>
                <dd>
                    {{ dateTime(pickList.cancelled_at) }}:
                    {{ pickList.cancel_reason }}
                </dd>
            </div>
            <div v-else>
                <dt>Completed</dt>
                <dd>
                    {{
                        isComplete
                            ? dateTime(pickList.completed_at)
                            : 'In progress'
                    }}
                </dd>
            </div>
        </dl>

        <PickProgress
            class="list-progress"
            :picked="pickedCount"
            :total="pickList.units.length"
        />
    </header>
</template>

<style scoped>
.meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 32px;
    margin-top: 8px;
}
.meta dt {
    color: var(--color-text-muted);
    font-size: 0.8125rem;
}
.meta dd {
    font-weight: 600;
}
.list-progress {
    margin-top: 16px;
}
</style>
