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
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="../student/evaluation-page.css">
    <title>Preview Evaluation Form</title>
    <style>
        :root {
            --preview-bg: #f0f2f5;
            --admin-accent: #6366f1;
        }

        body {
            background-color: var(--preview-bg);
            margin: 0;
            padding: 0;
        }

        .preview-banner {
            background: linear-gradient(90deg, #1e293b 0%, #334155 100%);
            color: #fff;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .preview-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .preview-badge {
            background: #f59e0b;
            color: #000;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
        }

        .exit-link {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: background 0.2s;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .exit-link:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .preview-wrapper {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .device-toggle {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
        }

        .device-btn {
            background: #fff;
            border: 1px solid #ddd;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all 0.2s;
        }

        .device-btn.active {
            background: var(--admin-accent);
            color: #fff;
            border-color: var(--admin-accent);
        }

        .preview-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid #e2e8f0;
            transition: width 0.3s ease;
            margin: 0 auto;
        }

        .preview-container.mobile {
            width: 375px;
        }

        .preview-content {
            padding: 40px;
            background-color: #fff;
        }

        .admin-note {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin-bottom: 30px;
            color: #1e3a8a;
            font-size: 0.9rem;
            border-radius: 0 4px 4px 0;
        }
    </style>
</head>

<body>
    <div class="preview-banner">
        <div class="preview-info">
            <span class="preview-badge">Preview Mode</span>
            <span>Teacher Evaluation Form</span>
        </div>
        <a href="evaluations.php" class="exit-link">Exit Preview</a>
    </div>

    <div class="preview-wrapper">
        <div class="device-toggle">
            <button class="device-btn active" onclick="setDevice('desktop')">Desktop View</button>
            <button class="device-btn" onclick="setDevice('mobile')">Mobile View</button>
        </div>

        <div id="previewContainer" class="preview-container">
            <div class="preview-content">
                <div class="admin-note">
                    <strong>Admin Note:</strong> This is a live preview of the evaluation form as seen by students. Interactive elements are functional for visual verification but will not submit data.
                </div>

                <div class="evaluation-header">
                    <h2>Evaluating: <span style="color: #666;">[Teacher Full Name]</span></h2>
                    <p style="margin-top: 10px;"><strong>Course:</strong> <span style="color: #666;">[CS101 - Introduction to Programming]</span></p>
                    <p><strong>Evaluation Period:</strong> <span style="color: #666;">[Academic Year 2024/25 - Semester 1]</span></p>
                </div>

                <form onsubmit="event.preventDefault(); alert('Submission is disabled in preview mode.');">
                    <div class="evaluation-form" style="margin-top: 30px;">
                        <?php foreach ($criteria as $criterion): ?>
                            <div class="criterion" style="padding: 25px; background: #fafafa; border-radius: 12px; margin-bottom: 30px; border: 1px solid #eee;">
                                <h3 style="margin-bottom: 8px; font-size: 1.1rem;"><?php echo htmlspecialchars($criterion['title']); ?></h3>
                                <p class="criterion-description" style="color: #64748b; font-size: 0.95rem; margin-bottom: 20px;"><?php echo htmlspecialchars($criterion['description']); ?></p>

                                <div class="rating-scale" style="display: flex; gap: 10px;">
                                    <?php for ($i = $criterion['rating_scale_min']; $i <= $criterion['rating_scale_max']; $i++): ?>
                                        <label class="rating-option" style="flex: 1;">
                                            <input type="radio" name="criterion_<?php echo $criterion['id']; ?>" value="<?php echo $i; ?>" style="display: none;">
                                            <span class="rating-value" style="display: block; text-align: center; padding: 12px; background: #fff; border: 1px solid #ddd; border-radius: 8px; cursor: pointer; font-weight: 700; transition: all 0.2s;"><?php echo $i; ?></span>
                                        </label>
                                    <?php endfor; ?>
                                </div>

                                <div class="rating-labels" style="display: flex; justify-content: space-between; margin-top: 10px; font-size: 0.8rem; color: #94a3b8; text-transform: uppercase; font-weight: 600;">
                                    <span class="low-label">Poor</span>
                                    <span class="high-label">Excellent</span>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="additional-comments" style="margin-top: 40px;">
                            <h3 style="margin-bottom: 15px;">Additional Comments</h3>
                            <textarea name="additional_comments" placeholder="Share any additional feedback or comments about this teacher (optional)" style="width: 100%; min-height: 120px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; resize: vertical;"></textarea>
                        </div>

                        <div class="form-actions" style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #eee; text-align: right;">
                            <button type="submit" class="submit-btn" style="background: #1e293b; color: #fff; border: none; padding: 12px 30px; border-radius: 6px; font-weight: 700; cursor: pointer; transition: background 0.2s;">Submit Evaluation</button>
                            <button type="button" class="cancel-btn" style="background: #fff; color: #666; border: 1px solid #ddd; padding: 12px 30px; border-radius: 6px; font-weight: 700; cursor: pointer; margin-left: 10px;">Cancel</button>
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

            btns.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            if (type === 'mobile') {
                container.classList.add('mobile');
            } else {
                container.classList.remove('mobile');
            }
        }

        // Add visual feedback for radio clicks in preview
        document.querySelectorAll('.rating-option').forEach(option => {
            const radio = option.querySelector('input');
            const span = option.querySelector('.rating-value');

            option.addEventListener('click', () => {
                // Clear others in the same group
                const group = option.closest('.rating-scale');
                group.querySelectorAll('.rating-value').forEach(s => {
                    s.style.background = '#fff';
                    s.style.color = '#000';
                    s.style.borderColor = '#ddd';
                });

                span.style.background = '#1e293b';
                span.style.color = '#fff';
                span.style.borderColor = '#1e293b';
            });
        });
    </script>
</body>

</html>