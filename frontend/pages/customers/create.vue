
<script setup lang="ts">
import { ref } from "vue";
import { useForm, useField } from "vee-validate";
import { z } from "zod";
import { useToast } from "~/composables/useToast";
import BaseSkeleton from "~/components/BaseSkeleton.vue";

const toast = useToast();
const loading = ref(false);

const schema = z.object({
    name: z.string().min(1, "Name is required"),
});

useForm();

const { handleSubmit } = useForm();

const { value: name, errorMessage } = useField<string>(
    "name",
    (value) => {
        const result = schema.shape.name.safeParse(value);

        return result.success
            ? true
            : result.error.issues[0]?.message ?? "Invalid name";
    },
);

const onSubmit = handleSubmit(async (values) => {
    loading.value = true;

    try {
        console.log(values);
        toast.success("Customer created successfully");
    } finally {
        loading.value = false;
    }
});
</script>
<template>
<div>
<h1>Create Customer</h1>
<BaseSkeleton v-if="loading" />
<form v-else @submit="onSubmit">
<label for="name">Name</label>
<input id="name" v-model="name" name="name" />
<span v-if="errorMessage" role="alert">{{ errorMessage }}</span>
<button type="submit">Create</button>
</form>
</div>
</template>
