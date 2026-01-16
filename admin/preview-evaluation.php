<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

checkRole('admin');

$db = (new Database())->getConnection();

// Get active or all criteria to preview
$stmt = $db->query("SELECT * FROM evaluation_criteria WHERE status = 'active' ORDER BY order_number");
$criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview Evaluation Form</title>
    <!-- Use the main style file for consistency, then override specifics -->
    <link rel="stylesheet" href="../style.css?v=3">

    <style>
        /* --- THEME & RESET --- */
        :root {
            --primary-black: #000000;
            --bg-body: #f3f4f6;
            /* Off-White */
            --bg-card: #ffffff;
            --text-main: #1e293b;
            --text-secondary: #64748b;
            --border-color: #e5e7eb;
            --accent-blue: #3b82f6;
            /* For links/hints */
        }

        body {
            background-color: var(--bg-body);
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--text-main);
        }

        /* --- PREVIEW HEADER BANNER --- */
        .preview-banner {
            background-color: var(--primary-black);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .preview-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .preview-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .preview-badge {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .exit-link {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: background 0.2s;
        }

        .exit-link:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* --- MAIN CONTAINER --- */
        .preview-wrapper {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px 60px 20px;
            /* Extra bottom padding for scroll */
        }

        /* --- DEVICE TOGGLE --- */
        .device-toggle {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .device-btn {
            background: white;
            border: 1px solid var(--border-color);
            padding: 0.6rem 1.5rem;
            border-radius: 99px;
            cursor: pointer;
            font-weight: 600;
            color: var(--text-secondary);
            transition: all 0.2s ease;
            font-size: 0.9rem;
        }

        .device-btn:hover {
            border-color: var(--primary-black);
            color: var(--primary-black);
        }

        .device-btn.active {
            background: var(--primary-black);
            color: white;
            border-color: var(--primary-black);
        }

        /* --- FORM CARD --- */
        .preview-container {
            background: var(--bg-card);
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            overflow: hidden;
            border: 1px solid var(--border-color);
            transition: max-width 0.3s ease;
            margin: 0 auto;
        }

        .preview-container.mobile {
            max-width: 375px;
            /* Mobile width */
        }

        .preview-content {
            padding: 3rem;
        }

        /* --- ADMIN NOTE --- */
        .admin-note {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            color: #1e3a8a;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            border-radius: 8px;
            font-size: 0.9rem;
            line-height: 1.5;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* --- EVALUATION HEADER --- */
        .evaluation-header {
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 2rem;
            margin-bottom: 2rem;
        }

        .evaluation-header h2 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-black);
            margin: 0 0 0.5rem 0;
        }

        .evaluation-header p {
            color: var(--text-secondary);
            margin: 0.25rem 0;
            font-size: 1rem;
        }

        .evaluation-header span {
            font-weight: 600;
            color: var(--text-main);
        }

        /* --- CRITERIA ITEMS --- */
        .criterion {
            padding: 1.5rem 0;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .criterion:last-child {
            border-bottom: none;
        }

        .criterion h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-main);
            margin: 0;
        }

        .criterion-description {
            font-size: 0.95rem;
            color: var(--text-secondary);
            line-height: 1.5;
            margin: 0;
        }

        /* --- RATING SCALE (The Buttons) --- */
        .rating-scale {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .rating-option {
            flex: 1;
            min-width: 40px;
        }

        .rating-option input {
            display: none;
            /* Hide default radios */
        }

        .rating-value {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 50px;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            color: var(--text-main);
            font-size: 1.1rem;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        }

        /* Hover State */
        .rating-option:hover .rating-value {
            border-color: var(--primary-black);
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        /* Selected State (Checked) */
        .rating-option input:checked+.rating-value {
            background-color: var(--primary-black);
            color: white;
            border-color: var(--primary-black);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .rating-labels {
            display: flex;
            justify-content: space-between;
            margin-top: 0.5rem;
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        /* --- COMMENTS SECTION --- */
        .additional-comments {
            margin-top: 2.5rem;
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 8px;
        }

        .additional-comments h3 {
            margin-top: 0;
            margin-bottom: 1rem;
            font-size: 1.1rem;
            color: var(--text-main);
        }

        /* Textarea */
        .additional-comments textarea {
            width: 100%;
            min-height: 120px;
            padding: 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            line-height: 1.5;
            color: var(--text-main);
            background-color: white;
            box-sizing: border-box;
            transition: border-color 0.2s, box-shadow 0.2s;
            resize: vertical;
        }

        .additional-comments textarea:focus {
            outline: none;
            border-color: var(--primary-black);
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        /* --- ACTIONS --- */
        .form-actions {
            margin-top: 2.5rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        .submit-btn {
            padding: 0.8rem 2rem;
            background: var(--primary-black);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
        }

        .submit-btn:hover {
            background-color: #333;
        }

        .cancel-btn {
            padding: 0.8rem 2rem;
            background: white;
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
        }

        .cancel-btn:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: var(--text-main);
        }

        /* Responsive Adjustments */
        @media (max-width: 600px) {
            .preview-banner {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .preview-wrapper {
                padding: 10px;
            }

            .rating-scale {
                gap: 0.5rem;
            }

            .rating-value {
                padding: 10px 5px;
                font-size: 1rem;
            }

            .form-actions {
                flex-direction: column-reverse;
            }

            .submit-btn,
            .cancel-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="preview-banner">
        <div class="preview-info">
            <span class="preview-badge">Preview Mode</span>
            <span class="preview-title">Teacher Evaluation Form</span>
        </div>
        <a href="evaluations.php" class="exit-link">Exit Preview &rarr;</a>
    </div>

    <div class="preview-wrapper">
        <!-- Device Toggles -->
        <div class="device-toggle">
            <button class="device-btn active" onclick="setDevice('desktop')">Desktop View</button>
            <button class="device-btn" onclick="setDevice('mobile')">Mobile View</button>
        </div>

        <!-- Form Container -->
        <div id="previewContainer" class="preview-container">
            <div class="preview-content">

                <!-- Admin Note -->
                <div class="admin-note">
                    <span style="font-size: 1.2rem;">ℹ️</span>
                    <div>
                        <strong>Admin Note:</strong> This is a live preview of the evaluation form. Interactive elements are functional for visual verification, but data will not be submitted.
                    </div>
                </div>

                <form onsubmit="event.preventDefault(); alert('Submission is disabled in preview mode.');">
                    <!-- Form Header -->
                    <div class="evaluation-header">
                        <h2>Evaluating: <span>[Teacher Full Name]</span></h2>
                        <p><strong>Course:</strong> <span>[CS101 - Introduction to Programming]</span></p>
                        <p><strong>Evaluation Period:</strong> <span>[Academic Year 2024/25 - Semester 1]</span></p>
                    </div>

                    <!-- Criteria Loop -->
                    <div class="evaluation-form">
                        <?php foreach ($criteria as $criterion): ?>
                            <div class="criterion">
                                <h3><?php echo htmlspecialchars($criterion['title']); ?></h3>
                                <p class="criterion-description"><?php echo htmlspecialchars($criterion['description']); ?></p>

                                <div class="rating-scale">
                                    <?php
                                    // Assuming 1-5 scale if DB doesn't provide limits
                                    $min = isset($criterion['rating_scale_min']) ? $criterion['rating_scale_min'] : 1;
                                    $max = isset($criterion['rating_scale_max']) ? $criterion['rating_scale_max'] : 5;

                                    for ($i = $min; $i <= $max; $i++):
                                    ?>
                                        <label class="rating-option">
                                            <input type="radio" name="criterion_<?php echo $criterion['id']; ?>" value="<?php echo $i; ?>">
                                            <span class="rating-value"><?php echo $i; ?></span>
                                        </label>
                                    <?php endfor; ?>
                                </div>

                                <div class="rating-labels">
                                    <span class="low-label">Poor</span>
                                    <span class="high-label">Excellent</span>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Comment Section -->
                        <div class="additional-comments">
                            <h3>Additional Comments (Optional)</h3>
                            <textarea name="additional_comments" placeholder="Share any additional feedback or comments about this teacher..."></textarea>
                        </div>

                        <!-- Actions -->
                        <div class="form-actions">
                            <button type="submit" class="submit-btn">Submit Evaluation</button>
                            <button type="button" class="cancel-btn" onclick="window.close()">Cancel</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function setDevice(type) {
            const container = document.getElementById('previewContainer');
            const btns = document.querySelectorAll('.device-btn');

            // Toggle Buttons
            btns.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // Toggle View
            if (type === 'mobile') {
                container.classList.add('mobile');
            } else {
                container.classList.remove('mobile');
            }
        }

        // Add interaction to radios for visual feedback
        document.querySelectorAll('.rating-option').forEach(option => {
            const radio = option.querySelector('input');

            // Initial check state
            if (radio.checked) {
                const span = option.querySelector('.rating-value');
                span.style.borderColor = 'var(--primary-black)';
                span.style.backgroundColor = 'var(--primary-black)';
                span.style.color = 'white';
            }

            option.addEventListener('click', () => {
                // Clear others in same group (simple visual clear)
                // Logic handled by radio name, but for CSS var manipulation:
                const group = option.closest('.criterion');
                group.querySelectorAll('.rating-value').forEach(s => {
                    s.style.backgroundColor = 'white';
                    s.style.color = 'var(--text-main)';
                    s.style.borderColor = 'var(--border-color)';
                });

                // Set clicked
                const span = option.querySelector('.rating-value');
                span.style.backgroundColor = 'var(--primary-black)';
                span.style.color = 'white';
                span.style.borderColor = 'var(--primary-black)';
            });
        });
    </script>
</body>

</html>