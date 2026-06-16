,
                // Commenting State
                activeComments: [],
                newCommentText: '',
                isPostingComment: false,
                replyingToId: null,
                replyingToUser: '',

                async fetchComments(requestId) {
                    if (!requestId) return;
                    try {
                        const response = await axios.get(`${this.appUrl}/api/workspaces/${this.workspaceId}/requests/${requestId}/comments`);
                        this.activeComments = response.data.map(c => ({
                            ...c,
                            replies: c.replies || []
                        }));
                        this.scrollToBottom();
                    } catch (error) {
                        console.error('Error fetching comments:', error);
                        toastr.error('Failed to load comments');
                    }
                },

                scrollToBottom() {
                    this.$nextTick(() => {
                        setTimeout(() => {
                            const marker = document.getElementById('comment-end-marker');
                            if (marker) {
                                marker.scrollIntoView({ behavior: 'smooth', block: 'end' });
                            }
                        }, 100);
                    });
                },

                setReplyingTo(comment) {
                    if (this.replyingToId === comment.id) {
                        this.replyingToId = null;
                        this.replyingToUser = '';
                    } else {
                        this.replyingToId = comment.id;
                        this.replyingToUser = comment.user?.name || 'User';
                        this.$nextTick(() => {
                            const textarea = document.querySelector('textarea[placeholder="Write a comment..."]');
                            if (textarea) textarea.focus();
                        });
                    }
                },

                async postComment(requestId) {
                    if (!this.newCommentText.trim()) return;
                    const pId = this.replyingToId;
                    this.isPostingComment = true;
                    try {
                        const response = await axios.post(`${this.appUrl}/api/workspaces/${this.workspaceId}/requests/${requestId}/comments`, {
                            content: this.newCommentText,
                            parent_id: pId
                        });
                        this.newCommentText = '';
                        this.replyingToId = null;
                        this.replyingToUser = '';
                        if (response.data) {
                            this.handleCommentCreated({ comment: response.data });
                        }
                    } catch (error) {
                        console.error('Error posting comment:', error);
                        toastr.error('Failed to post comment');
                    } finally {
                        this.isPostingComment = false;
                    }
                },

                async deleteComment(requestId, commentId) {
                    if (!confirm('Are you sure?')) return;
                    try {
                        await axios.delete(`${this.appUrl}/api/workspaces/${this.workspaceId}/requests/${requestId}/comments/${commentId}`);
                        this.activeComments = this.activeComments.filter(c => c.id !== commentId);
                        this.activeComments.forEach(c => {
                            if (c.replies) c.replies = c.replies.filter(r => r.id !== commentId);
                        });
                        toastr.success('Deleted');
                    } catch (error) {
                        toastr.error('Failed');
                    }
                },

                handleCommentCreated(e) {
                    if (!this.currentRequest || parseInt(e.comment.request_id) !== parseInt(this.currentRequest.id)) return;
                    
                    const comment = e.comment;
                    if (comment.parent_id) {
                        const parent = this.activeComments.find(c => c.id == comment.parent_id);
                        if (parent) {
                            if (!parent.replies) parent.replies = [];
                            if (!parent.replies.some(r => r.id === comment.id)) {
                                parent.replies.push(comment);
                                this.scrollToBottom();
                            }
                        }
                    } else {
                        if (!this.activeComments.some(c => c.id === comment.id)) {
                            this.activeComments.push({ ...comment, replies: comment.replies || [] });
                            this.scrollToBottom();
                        }
                    }
                },

                handleCommentDeleted(e) {
                    if (!this.currentRequest || parseInt(e.requestId) !== parseInt(this.currentRequest.id)) return;

                    const commentId = e.commentId;
                    
                    // Remove from top-level
                    this.activeComments = this.activeComments.filter(c => c.id !== commentId);
                    
                    // Remove from nested replies
                    this.activeComments.forEach(c => {
                        if (c.replies) {
                            c.replies = c.replies.filter(r => r.id !== commentId);
                        }
                    });
                },

                formatCommentDate(dateString) {
                    if (!dateString) return '';
                    const date = new Date(dateString);
                    const now = new Date();
                    if (date.toDateString() === now.toDateString()) {
                        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    }
                    return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
                },
