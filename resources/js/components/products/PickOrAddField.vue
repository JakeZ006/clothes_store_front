<script>
// The dropdown value meaning "add a new one": the name is typed in the input below instead.
export const NEW = 'new';
</script>

<script setup>
// A dropdown of existing options (e.g. manufacturers) with a last option to type a new name.
// v-model is the chosen id, or NEW; v-model:new-name is the typed name.
const choice = defineModel({ type: [String, Number], required: true });
const newName = defineModel('newName', { type: String, required: true });

defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    // What is being chosen, lower case: "manufacturer".
    noun: { type: String, required: true },
    // Each { id, name }.
    options: { type: Array, required: true },
    error: { type: String, default: '' },
});
</script>

<template>
    <div class="form-field">
        <label class="form-label" :for="id">{{ label }}</label>
        <select
            :id="id"
            v-model="choice"
            class="field form-input select"
            required
        >
            <option value="" disabled>Choose a {{ noun }}</option>
            <option
                v-for="option in options"
                :key="option.id"
                :value="option.id"
            >
                {{ option.name }}
            </option>
            <option :value="NEW">+ Add new {{ noun }}…</option>
        </select>
        <input
            v-if="choice === NEW"
            v-model="newName"
            v-focus
            class="field form-input"
            type="text"
            maxlength="255"
            :placeholder="`New ${noun} name`"
            :aria-label="`New ${noun} name`"
        />
        <span v-if="error" class="form-error">{{ error }}</span>
    </div>
</template>
