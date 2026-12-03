/**
 * Admin resources. Each entry drives a generic list page (columns, filters) and
 * a generic create/edit page (form sections), talking to /admin/api/{endpoint}.
 *
 * Column types: title, text, badge, bool, count, money, date, ago, relation, image
 * Field types:  text, textarea, richtext, number, money, toggle, select, date,
 *               datetime, url, email, password, image, gallery, list, tags,
 *               multiselect, keyvalue
 */

const publishedFilter = {
    key: 'is_published',
    label: 'Visibility',
    options: [
        { value: 'true', label: 'Published' },
        { value: 'false', label: 'Hidden' },
    ],
};

const activeFilter = {
    key: 'is_active',
    label: 'Visibility',
    options: [
        { value: 'true', label: 'Active' },
        { value: 'false', label: 'Hidden' },
    ],
};

const orderField = { key: 'sort_order', label: 'Display order', type: 'number', help: 'Lower numbers appear first.' };

export const resources = {
    departments: {
        label: 'Departments',
        singular: 'Department',
        icon: 'layers',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'departments',
        titleKey: 'name',
        description: 'The eight business divisions shown across the website.',
        seo: { titleFrom: 'name', descriptionFrom: 'summary', path: 'departments' },
        defaults: { is_active: true, sort_order: 0 },
        columns: [
            { key: 'name', label: 'Department', type: 'title', image: 'image', subtitle: 'tagline' },
            { key: 'services_count', label: 'Services', type: 'count' },
            { key: 'sort_order', label: 'Order', type: 'text', sortable: true },
            { key: 'is_active', label: 'Visibility', type: 'bool', on: 'Active', off: 'Hidden' },
            { key: 'updated_at', label: 'Updated', type: 'ago' },
        ],
        filters: [activeFilter],
        form: {
            main: [
                {
                    title: 'Details',
                    fields: [
                        { key: 'name', label: 'Name', type: 'text', required: true, placeholder: 'Artificial Intelligence & Automation' },
                        { key: 'tagline', label: 'Tagline', type: 'text', placeholder: 'One memorable line' },
                        { key: 'summary', label: 'Summary', type: 'textarea', rows: 3, help: 'Shown on cards and listings.' },
                        { key: 'description', label: 'Full description', type: 'richtext' },
                    ],
                },
            ],
            side: [
                {
                    title: 'Publishing',
                    fields: [
                        { key: 'is_active', label: 'Visible on website', type: 'toggle' },
                        orderField,
                        { key: 'icon', label: 'Icon name', type: 'text', placeholder: 'cpu', help: 'Icon keyword used by the website.' },
                    ],
                },
                { title: 'Cover image', fields: [{ key: 'image', type: 'image', folder: 'departments' }] },
            ],
        },
    },

    services: {
        label: 'Services',
        singular: 'Service',
        icon: 'sparkles',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'services',
        titleKey: 'name',
        description: 'Individual offerings under each department.',
        seo: { titleFrom: 'name', descriptionFrom: 'summary', path: 'services' },
        defaults: { is_active: true, is_featured: false, sort_order: 0, features: [] },
        columns: [
            { key: 'name', label: 'Service', type: 'title', image: 'image', subtitle: 'summary' },
            { key: 'department', label: 'Department', type: 'relation' },
            { key: 'starting_price', label: 'From', type: 'money' },
            { key: 'is_featured', label: 'Featured', type: 'bool', on: 'Featured', off: '—', quiet: true },
            { key: 'is_active', label: 'Visibility', type: 'bool', on: 'Active', off: 'Hidden' },
        ],
        filters: [{ key: 'department_id', label: 'Department', source: 'departments' }, activeFilter],
        form: {
            main: [
                {
                    title: 'Details',
                    fields: [
                        { key: 'name', label: 'Name', type: 'text', required: true },
                        { key: 'summary', label: 'Summary', type: 'textarea', rows: 3 },
                        { key: 'description', label: 'Full description', type: 'richtext' },
                        { key: 'features', label: 'Key features', type: 'list', placeholder: 'Add a feature and press Enter' },
                    ],
                },
            ],
            side: [
                {
                    title: 'Publishing',
                    fields: [
                        { key: 'department_id', label: 'Department', type: 'select', source: 'departments', required: true },
                        { key: 'is_active', label: 'Visible on website', type: 'toggle' },
                        { key: 'is_featured', label: 'Feature on homepage', type: 'toggle' },
                        { key: 'starting_price', label: 'Starting price', type: 'money' },
                        orderField,
                    ],
                },
                { title: 'Image', fields: [{ key: 'image', type: 'image', folder: 'services' }] },
            ],
        },
    },

    projects: {
        label: 'Portfolio',
        singular: 'Project',
        icon: 'briefcase',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'projects',
        titleKey: 'title',
        description: 'Case studies that prove what Marvel delivers.',
        seo: { titleFrom: 'title', descriptionFrom: 'summary', path: 'projects' },
        defaults: { is_published: false, is_featured: false, sort_order: 0, technologies: [], gallery: [], service_ids: [] },
        load: (record) => ({ ...record, service_ids: (record.services ?? []).map((service) => service.id) }),
        columns: [
            { key: 'title', label: 'Project', type: 'title', image: 'cover_image', subtitle: 'client_name' },
            { key: 'department', label: 'Department', type: 'relation' },
            { key: 'completed_on', label: 'Completed', type: 'date', sortable: true },
            { key: 'is_featured', label: 'Featured', type: 'bool', on: 'Featured', off: '—', quiet: true },
            { key: 'is_published', label: 'Visibility', type: 'bool', on: 'Published', off: 'Draft' },
        ],
        filters: [{ key: 'department_id', label: 'Department', source: 'departments' }, publishedFilter],
        form: {
            main: [
                {
                    title: 'Case study',
                    fields: [
                        { key: 'title', label: 'Project title', type: 'text', required: true },
                        { key: 'client_name', label: 'Client', type: 'text', span: 'half' },
                        { key: 'industry', label: 'Industry', type: 'text', span: 'half' },
                        { key: 'summary', label: 'Summary', type: 'textarea', rows: 3 },
                        { key: 'body', label: 'The story', type: 'richtext', help: 'Challenge, solution and results.' },
                    ],
                },
                {
                    title: 'Delivery',
                    fields: [
                        { key: 'service_ids', label: 'Services delivered', type: 'multiselect', source: 'services' },
                        { key: 'technologies', label: 'Technologies', type: 'list', placeholder: 'Laravel, Vue, OpenAI…' },
                        { key: 'project_url', label: 'Live URL', type: 'url', span: 'half' },
                        { key: 'completed_on', label: 'Completed on', type: 'date', span: 'half' },
                    ],
                },
                { title: 'Gallery', fields: [{ key: 'gallery', type: 'gallery', folder: 'projects' }] },
            ],
            side: [
                {
                    title: 'Publishing',
                    fields: [
                        { key: 'is_published', label: 'Published', type: 'toggle' },
                        { key: 'is_featured', label: 'Featured project', type: 'toggle' },
                        { key: 'department_id', label: 'Department', type: 'select', source: 'departments' },
                        orderField,
                    ],
                },
                { title: 'Cover image', fields: [{ key: 'cover_image', type: 'image', folder: 'projects' }] },
            ],
        },
    },

    products: {
        label: 'Products',
        singular: 'Product',
        icon: 'cube',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'products',
        titleKey: 'name',
        description: 'Proprietary products and innovations, like Marvel Business Manager.',
        seo: { titleFrom: 'name', descriptionFrom: 'summary', path: 'products' },
        defaults: { status: 'concept', is_published: false, is_featured: false, sort_order: 0, features: [] },
        columns: [
            { key: 'name', label: 'Product', type: 'title', image: 'logo', subtitle: 'tagline' },
            { key: 'status', label: 'Stage', type: 'badge', source: 'enum:product_status' },
            { key: 'launch_date', label: 'Launch', type: 'date' },
            { key: 'is_published', label: 'Visibility', type: 'bool', on: 'Published', off: 'Hidden' },
        ],
        filters: [{ key: 'status', label: 'Stage', source: 'enum:product_status' }, publishedFilter],
        form: {
            main: [
                {
                    title: 'Product',
                    fields: [
                        { key: 'name', label: 'Name', type: 'text', required: true },
                        { key: 'tagline', label: 'Tagline', type: 'text' },
                        { key: 'summary', label: 'Summary', type: 'textarea', rows: 3 },
                        { key: 'description', label: 'Description', type: 'richtext' },
                        { key: 'features', label: 'Features', type: 'list' },
                    ],
                },
            ],
            side: [
                {
                    title: 'Status',
                    fields: [
                        { key: 'status', label: 'Stage', type: 'select', source: 'enum:product_status', required: true },
                        { key: 'is_published', label: 'Published', type: 'toggle' },
                        { key: 'is_featured', label: 'Featured', type: 'toggle' },
                        { key: 'launch_date', label: 'Launch date', type: 'date' },
                        { key: 'product_url', label: 'Product URL', type: 'url' },
                        orderField,
                    ],
                },
                { title: 'Logo', fields: [{ key: 'logo', type: 'image', folder: 'products' }] },
                { title: 'Cover image', fields: [{ key: 'cover_image', type: 'image', folder: 'products' }] },
            ],
        },
    },

    testimonials: {
        label: 'Testimonials',
        singular: 'Testimonial',
        icon: 'quote',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'testimonials',
        titleKey: 'author_name',
        description: 'Words from happy clients and students.',
        defaults: { is_published: false, rating: 5, sort_order: 0 },
        columns: [
            { key: 'author_name', label: 'Author', type: 'title', image: 'avatar', subtitle: 'company' },
            { key: 'quote', label: 'Quote', type: 'text', truncate: true },
            { key: 'rating', label: 'Rating', type: 'rating' },
            { key: 'is_published', label: 'Visibility', type: 'bool', on: 'Published', off: 'Hidden' },
        ],
        filters: [publishedFilter],
        form: {
            main: [
                {
                    title: 'Testimonial',
                    fields: [
                        { key: 'quote', label: 'Quote', type: 'textarea', rows: 5, required: true },
                        { key: 'author_name', label: 'Author name', type: 'text', required: true, span: 'half' },
                        { key: 'author_title', label: 'Job title', type: 'text', span: 'half' },
                        { key: 'company', label: 'Company', type: 'text', span: 'half' },
                        { key: 'rating', label: 'Rating (1–5)', type: 'number', min: 1, max: 5, span: 'half' },
                    ],
                },
            ],
            side: [
                {
                    title: 'Publishing',
                    fields: [
                        { key: 'is_published', label: 'Published', type: 'toggle' },
                        { key: 'department_id', label: 'Department', type: 'select', source: 'departments' },
                        { key: 'project_id', label: 'Related project', type: 'select', source: 'projects' },
                        orderField,
                    ],
                },
                { title: 'Photo', fields: [{ key: 'avatar', type: 'image', folder: 'testimonials', round: true }] },
            ],
        },
    },

    'team-members': {
        label: 'Team',
        singular: 'Team member',
        icon: 'users',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'team-members',
        titleKey: 'name',
        description: 'The associates featured on the About page.',
        defaults: { is_published: true, sort_order: 0, social_links: {} },
        columns: [
            { key: 'name', label: 'Name', type: 'title', image: 'photo', subtitle: 'position', round: true },
            { key: 'department', label: 'Department', type: 'relation' },
            { key: 'sort_order', label: 'Order', type: 'text', sortable: true },
            { key: 'is_published', label: 'Visibility', type: 'bool', on: 'Shown', off: 'Hidden' },
        ],
        filters: [{ key: 'department_id', label: 'Department', source: 'departments' }, publishedFilter],
        form: {
            main: [
                {
                    title: 'Profile',
                    fields: [
                        { key: 'name', label: 'Full name', type: 'text', required: true, span: 'half' },
                        { key: 'position', label: 'Role', type: 'text', required: true, span: 'half', placeholder: 'Project Lead' },
                        { key: 'email', label: 'Email', type: 'email', span: 'half' },
                        { key: 'department_id', label: 'Department', type: 'select', source: 'departments', span: 'half' },
                        { key: 'bio', label: 'Bio', type: 'textarea', rows: 5 },
                    ],
                },
                {
                    title: 'Social links',
                    fields: [{ key: 'social_links', type: 'keyvalue', keys: ['linkedin', 'x', 'instagram', 'github', 'website'] }],
                },
            ],
            side: [
                { title: 'Publishing', fields: [{ key: 'is_published', label: 'Show on website', type: 'toggle' }, orderField] },
                { title: 'Photo', fields: [{ key: 'photo', type: 'image', folder: 'team', round: true }] },
            ],
        },
    },

    courses: {
        label: 'Courses',
        singular: 'Course',
        icon: 'academic',
        group: 'Digital Academy',
        permission: 'academy.manage',
        endpoint: 'courses',
        titleKey: 'title',
        description: 'The Digital Academy catalogue.',
        seo: { titleFrom: 'title', descriptionFrom: 'summary', path: 'courses' },
        defaults: { level: 'beginner', delivery_mode: 'onsite', fee: 0, is_published: false, is_featured: false, sort_order: 0, curriculum: [], requirements: [] },
        columns: [
            { key: 'title', label: 'Course', type: 'title', image: 'cover_image', subtitle: 'category' },
            { key: 'level', label: 'Level', type: 'badge', source: 'enum:course_level', tone: 'neutral' },
            { key: 'fee', label: 'Fee', type: 'money', currencyKey: 'currency', sortable: true },
            { key: 'registrations_count', label: 'Students', type: 'count' },
            { key: 'is_published', label: 'Visibility', type: 'bool', on: 'Published', off: 'Draft' },
        ],
        filters: [{ key: 'level', label: 'Level', source: 'enum:course_level' }, { key: 'delivery_mode', label: 'Mode', source: 'enum:delivery_mode' }, publishedFilter],
        form: {
            main: [
                {
                    title: 'Course',
                    fields: [
                        { key: 'title', label: 'Title', type: 'text', required: true },
                        { key: 'category', label: 'Category', type: 'text', span: 'half', placeholder: 'Office Productivity' },
                        { key: 'duration', label: 'Duration', type: 'text', span: 'half', placeholder: '6 weeks' },
                        { key: 'summary', label: 'Summary', type: 'textarea', rows: 3 },
                        { key: 'description', label: 'Description', type: 'richtext' },
                    ],
                },
                {
                    title: 'Syllabus',
                    fields: [
                        { key: 'curriculum', label: 'Curriculum modules', type: 'list', placeholder: 'Add a module' },
                        { key: 'requirements', label: 'Requirements', type: 'list', placeholder: 'e.g. Laptop' },
                    ],
                },
            ],
            side: [
                {
                    title: 'Enrolment',
                    fields: [
                        { key: 'is_published', label: 'Published', type: 'toggle' },
                        { key: 'is_featured', label: 'Featured', type: 'toggle' },
                        { key: 'level', label: 'Level', type: 'select', source: 'enum:course_level', required: true },
                        { key: 'delivery_mode', label: 'Delivery', type: 'select', source: 'enum:delivery_mode', required: true },
                        { key: 'fee', label: 'Fee', type: 'money', required: true, span: 'half' },
                        { key: 'currency', label: 'Currency', type: 'text', required: true, maxlength: 3, span: 'half', defaultFrom: 'currency' },
                        orderField,
                    ],
                },
                { title: 'Cover image', fields: [{ key: 'cover_image', type: 'image', folder: 'courses' }] },
            ],
        },
        related: { resource: 'course-batches', foreignKey: 'course_id', title: 'Intakes', description: 'Scheduled cohorts students can register for.' },
    },

    'course-batches': {
        label: 'Intakes',
        singular: 'Intake',
        icon: 'calendar',
        group: 'Digital Academy',
        permission: 'academy.manage',
        endpoint: 'course-batches',
        titleKey: 'name',
        description: 'Scheduled cohorts for each course.',
        defaults: { status: 'upcoming' },
        columns: [
            { key: 'name', label: 'Intake', type: 'title', subtitle: 'schedule' },
            { key: 'course', label: 'Course', type: 'relation', relationKey: 'title' },
            { key: 'starts_on', label: 'Starts', type: 'date', sortable: true },
            { key: 'registrations_count', label: 'Registered', type: 'capacity' },
            { key: 'status', label: 'Status', type: 'badge', source: 'enum:batch_status' },
        ],
        filters: [{ key: 'course_id', label: 'Course', source: 'courses' }, { key: 'status', label: 'Status', source: 'enum:batch_status' }],
        form: {
            main: [
                {
                    title: 'Intake',
                    fields: [
                        { key: 'course_id', label: 'Course', type: 'select', source: 'courses', required: true },
                        { key: 'name', label: 'Name', type: 'text', required: true, placeholder: 'January 2027 Cohort' },
                        { key: 'starts_on', label: 'Starts on', type: 'date', required: true, span: 'half' },
                        { key: 'ends_on', label: 'Ends on', type: 'date', span: 'half' },
                        { key: 'schedule', label: 'Schedule', type: 'text', placeholder: 'Mon, Wed, Fri · 10:00–12:00' },
                        { key: 'venue', label: 'Venue', type: 'text' },
                    ],
                },
            ],
            side: [
                {
                    title: 'Availability',
                    fields: [
                        { key: 'status', label: 'Status', type: 'select', source: 'enum:batch_status', required: true },
                        { key: 'capacity', label: 'Seats', type: 'number', min: 1, help: 'Leave empty for unlimited.' },
                    ],
                },
            ],
        },
    },

    posts: {
        label: 'Articles',
        singular: 'Article',
        icon: 'pencil',
        group: 'Blog',
        permission: 'blog.manage',
        endpoint: 'posts',
        titleKey: 'title',
        description: 'Technology insights and company news.',
        seo: { titleFrom: 'title', descriptionFrom: 'excerpt', path: 'blog' },
        defaults: { status: 'draft', is_featured: false, tags: [] },
        load: (record) => ({ ...record, tags: (record.tags ?? []).map((tag) => tag.name) }),
        columns: [
            { key: 'title', label: 'Article', type: 'title', image: 'cover_image', subtitle: 'excerpt' },
            { key: 'category', label: 'Category', type: 'relation' },
            { key: 'author', label: 'Author', type: 'relation' },
            { key: 'status', label: 'Status', type: 'badge', source: 'enum:post_status' },
            { key: 'published_at', label: 'Published', type: 'date', sortable: true },
        ],
        filters: [{ key: 'status', label: 'Status', source: 'enum:post_status' }, { key: 'post_category_id', label: 'Category', source: 'post_categories' }],
        form: {
            main: [
                {
                    title: 'Article',
                    fields: [
                        { key: 'title', label: 'Headline', type: 'text', required: true, large: true },
                        { key: 'excerpt', label: 'Excerpt', type: 'textarea', rows: 2, help: 'A short teaser for listings and social shares.' },
                        { key: 'body', label: 'Body', type: 'richtext', required: true, tall: true },
                    ],
                },
            ],
            side: [
                {
                    title: 'Publishing',
                    fields: [
                        { key: 'status', label: 'Status', type: 'select', source: 'enum:post_status', required: true },
                        { key: 'published_at', label: 'Publish date', type: 'datetime', help: 'Required for scheduled posts.' },
                        { key: 'is_featured', label: 'Featured article', type: 'toggle' },
                    ],
                },
                {
                    title: 'Organise',
                    fields: [
                        { key: 'post_category_id', label: 'Category', type: 'select', source: 'post_categories' },
                        { key: 'tags', label: 'Tags', type: 'tags', source: 'tags' },
                    ],
                },
                { title: 'Cover image', fields: [{ key: 'cover_image', type: 'image', folder: 'posts' }] },
            ],
        },
    },

    'post-categories': {
        label: 'Categories',
        singular: 'Category',
        icon: 'folder',
        group: 'Blog',
        permission: 'blog.manage',
        endpoint: 'post-categories',
        titleKey: 'name',
        description: 'Group articles by topic.',
        defaults: { sort_order: 0 },
        columns: [
            { key: 'name', label: 'Category', type: 'title', subtitle: 'description' },
            { key: 'posts_count', label: 'Articles', type: 'count' },
            { key: 'sort_order', label: 'Order', type: 'text', sortable: true },
        ],
        filters: [],
        form: {
            main: [
                {
                    title: 'Category',
                    fields: [
                        { key: 'name', label: 'Name', type: 'text', required: true },
                        { key: 'description', label: 'Description', type: 'textarea', rows: 2 },
                    ],
                },
            ],
            side: [{ title: 'Ordering', fields: [orderField] }],
        },
    },

    faqs: {
        label: 'FAQs',
        singular: 'Question',
        icon: 'help',
        group: 'Content',
        permission: 'content.manage',
        endpoint: 'faqs',
        titleKey: 'question',
        description: 'Answers to the questions clients and students ask most.',
        defaults: { group: 'general', is_published: true, sort_order: 0 },
        columns: [
            { key: 'question', label: 'Question', type: 'title', subtitle: 'answer' },
            { key: 'group', label: 'Group', type: 'badge', tone: 'neutral' },
            { key: 'department', label: 'Department', type: 'relation' },
            { key: 'is_published', label: 'Visibility', type: 'bool', on: 'Published', off: 'Hidden' },
        ],
        filters: [
            {
                key: 'group',
                label: 'Group',
                options: ['general', 'services', 'academy', 'payments'].map((value) => ({ value, label: value[0].toUpperCase() + value.slice(1) })),
            },
            publishedFilter,
        ],
        form: {
            main: [
                {
                    title: 'Question',
                    fields: [
                        { key: 'question', label: 'Question', type: 'text', required: true },
                        { key: 'answer', label: 'Answer', type: 'textarea', rows: 6, required: true },
                    ],
                },
            ],
            side: [
                {
                    title: 'Placement',
                    fields: [
                        { key: 'is_published', label: 'Published', type: 'toggle' },
                        { key: 'group', label: 'Group', type: 'text', required: true, help: 'e.g. general, academy, payments' },
                        { key: 'department_id', label: 'Department', type: 'select', source: 'departments' },
                        orderField,
                    ],
                },
            ],
        },
    },

    users: {
        label: 'Staff',
        singular: 'Staff member',
        icon: 'users',
        group: 'Administration',
        permission: 'users.manage',
        endpoint: 'users',
        titleKey: 'name',
        noCreate: { label: 'Invite staff', to: { name: 'invitations' } },
        description: 'Everyone who can sign in. New people join by invitation.',
        defaults: {},
        load: (record) => ({ ...record, roles: (record.roles ?? []).map((role) => role.name) }),
        columns: [
            { key: 'name', label: 'Name', type: 'title', image: 'avatar', subtitle: 'email', round: true, initials: true },
            { key: 'roles', label: 'Roles', type: 'roles' },
            { key: 'two_factor_confirmed_at', label: '2FA', type: 'bool', on: 'On', off: 'Off' },
            { key: 'last_login_at', label: 'Last sign-in', type: 'ago', sortable: true },
            { key: 'is_active', label: 'Access', type: 'bool', on: 'Active', off: 'Disabled' },
        ],
        filters: [
            { key: 'role', label: 'Role', source: 'roles', param: true },
            {
                key: 'is_active',
                label: 'Access',
                options: [
                    { value: 'true', label: 'Active' },
                    { value: 'false', label: 'Disabled' },
                ],
            },
        ],
        form: {
            main: [
                {
                    title: 'Profile',
                    fields: [
                        { key: 'name', label: 'Full name', type: 'text', required: true, span: 'half' },
                        { key: 'phone', label: 'Phone', type: 'text', span: 'half' },
                        { key: 'department_id', label: 'Department', type: 'select', source: 'departments' },
                    ],
                },
                {
                    title: 'Roles',
                    fields: [{ key: 'roles', label: 'What this person can do', type: 'multiselect', source: 'roles', help: 'Changing roles signs the person out so new permissions apply immediately.' }],
                },
            ],
            side: [
                { title: 'Access', fields: [{ key: 'is_active', label: 'Can sign in', type: 'toggle', help: 'Turning this off signs them out everywhere.' }] },
                { title: 'Avatar', fields: [{ key: 'avatar', type: 'image', folder: 'users', round: true }] },
            ],
        },
        actions: [
            { label: 'Send password reset', icon: 'mail', method: 'post', path: (id) => `/users/${id}/password-reset`, success: 'Password reset link sent' },
            {
                label: 'Reset two-factor',
                icon: 'lock',
                method: 'delete',
                path: (id) => `/users/${id}/two-factor`,
                when: (record) => record.two_factor_confirmed_at,
                confirm: { title: 'Reset two-factor authentication?', message: 'Use this when someone lost their phone. They will set it up again at their next sign-in.', confirmLabel: 'Reset', danger: true },
                success: 'Two-factor authentication reset',
            },
        ],
    },

    'newsletter-subscribers': {
        label: 'Subscribers',
        singular: 'Subscriber',
        icon: 'mail',
        group: 'Administration',
        permission: 'subscribers.manage',
        endpoint: 'newsletter-subscribers',
        titleKey: 'email',
        readOnly: true,
        exportUrl: '/admin/api/newsletter-subscribers/export',
        description: 'Everyone who signed up for updates.',
        columns: [
            { key: 'email', label: 'Email', type: 'title', subtitle: 'name', initials: true, round: true },
            { key: 'created_at', label: 'Subscribed', type: 'ago', sortable: true },
            { key: 'unsubscribed_at', label: 'Status', type: 'subscription' },
        ],
        filters: [],
    },
};

/**
 * Inbox pages: public submissions, shown in a list + detail split view.
 */
export const inboxes = {
    inquiries: {
        label: 'Inquiries',
        singular: 'Inquiry',
        icon: 'inbox',
        endpoint: 'inquiries',
        statusSource: 'enum:inquiry_status',
        unreadStatus: 'new',
        description: 'Messages sent through the contact form.',
        title: (item) => item.subject,
        person: (item) => item.name,
        editable: [{ key: 'status', label: 'Status', type: 'select', source: 'enum:inquiry_status' }],
    },
    'project-requests': {
        label: 'Project requests',
        singular: 'Project request',
        icon: 'rocket',
        endpoint: 'project-requests',
        statusSource: 'enum:project_request_status',
        unreadStatus: 'new',
        description: 'Quote requests from prospective clients.',
        title: (item) => item.project_title,
        person: (item) => item.name,
        editable: [
            { key: 'status', label: 'Status', type: 'select', source: 'enum:project_request_status' },
            { key: 'priority', label: 'Priority', type: 'select', source: 'enum:priority' },
            { key: 'assigned_to', label: 'Assigned to', type: 'select', source: 'users' },
            { key: 'quoted_amount', label: 'Quote amount', type: 'money', span: 'half', permission: 'finance.manage' },
            { key: 'currency', label: 'Currency', type: 'text', maxlength: 3, span: 'half', defaultFrom: 'currency', permission: 'finance.manage' },
            { key: 'admin_notes', label: 'Internal notes', type: 'textarea', rows: 4 },
        ],
    },
    'student-registrations': {
        label: 'Registrations',
        singular: 'Registration',
        icon: 'academic',
        endpoint: 'student-registrations',
        statusSource: 'enum:registration_status',
        unreadStatus: 'pending',
        description: 'Digital Academy applications.',
        title: (item) => item.course?.title ?? 'Course registration',
        person: (item) => item.full_name,
        editable: [
            { key: 'status', label: 'Status', type: 'select', source: 'enum:registration_status' },
            { key: 'payment_status', label: 'Payment', type: 'select', source: 'enum:payment_status', span: 'half', permission: 'finance.manage' },
            { key: 'amount_paid', label: 'Amount paid', type: 'money', span: 'half', permission: 'finance.manage' },
            { key: 'admin_notes', label: 'Internal notes', type: 'textarea', rows: 4 },
        ],
    },
};

export const navigation = [
    { label: 'Overview', items: [{ label: 'Dashboard', icon: 'home', to: { name: 'dashboard' }, permission: 'dashboard.view' }] },
    {
        label: 'Inbox',
        items: Object.entries(inboxes).map(([key, inbox]) => ({ label: inbox.label, icon: inbox.icon, to: { name: 'inbox', params: { inbox: key } }, badge: key, permission: 'inbox.view' })),
    },
    ...['Content', 'Digital Academy', 'Blog'].map((group) => ({
        label: group,
        items: Object.entries(resources)
            .filter(([, resource]) => resource.group === group)
            .map(([key, resource]) => ({ label: resource.label, icon: resource.icon, to: { name: 'resource.index', params: { resource: key } }, permission: resource.permission })),
    })),
    {
        label: 'Administration',
        items: [
            { label: 'Staff', icon: 'users', to: { name: 'resource.index', params: { resource: 'users' } }, permission: 'users.manage' },
            { label: 'Invitations', icon: 'mail', to: { name: 'invitations' }, permission: 'users.manage' },
            { label: 'Roles & permissions', icon: 'shield', to: { name: 'roles' }, permission: 'users.manage' },
            { label: 'Activity log', icon: 'clock', to: { name: 'activity' }, permission: 'activity.view' },
            { label: 'Subscribers', icon: 'mail', to: { name: 'resource.index', params: { resource: 'newsletter-subscribers' } }, permission: 'subscribers.manage' },
            { label: 'Settings', icon: 'cog', to: { name: 'settings' }, permission: 'settings.manage' },
        ],
    },
    { label: 'Account', items: [{ label: 'Security', icon: 'lock', to: { name: 'security' } }] },
];
