import { Upload } from 'tus-js-client'

const RETRY_DELAYS_MS = [0, 3000, 5000, 10000, 20000, 60000]

/**
 * Sends the chosen file straight to Bunny Stream over TUS. The server first creates the empty video and signs
 * the upload (`createUpload`); the field's state becomes the video id once the whole file is in.
 */
export default function bunnyVideoUploadFormComponent({
    state,
    embedUrlPrefix,
    uploadingMessage,
    failedMessage,
}) {
    return {
        state,
        embedUrlPrefix,
        progress: 0,
        isUploading: false,
        isUploaded: false,
        error: null,
        tusUpload: null,
        form: null,

        init() {
            this.form = this.$el.closest('form')
        },

        async upload(input) {
            const file = input.files[0]
            input.value = ''

            if (!file) {
                return
            }

            this.start()

            let authorization = null

            try {
                authorization = await this.$callSchemaComponentMethod(
                    'createUpload',
                    { fileName: file.name },
                )
            } catch {
                authorization = null
            }

            if (!authorization) {
                this.finish(failedMessage)

                return
            }

            this.tusUpload = new Upload(file, {
                endpoint: authorization.url,
                retryDelays: RETRY_DELAYS_MS,
                storeFingerprintForResuming: false,
                headers: {
                    AuthorizationSignature: authorization.signature,
                    AuthorizationExpire: String(authorization.expiresAt),
                    LibraryId: String(authorization.libraryId),
                    VideoId: authorization.videoId,
                },
                metadata: {
                    filetype: file.type,
                    title: file.name,
                },
                onProgress: (bytesSent, bytesTotal) => {
                    this.progress = Math.floor((bytesSent / bytesTotal) * 100)
                },
                onError: () => this.finish(failedMessage),
                onSuccess: () => {
                    this.state = authorization.videoId
                    this.isUploaded = true
                    this.finish(null)
                },
            })

            this.tusUpload.start()
        },

        cancel() {
            this.tusUpload?.abort()
            this.finish(null)
        },

        remove() {
            this.state = null
            this.isUploaded = false
        },

        start() {
            this.error = null
            this.isUploaded = false
            this.progress = 0
            this.isUploading = true
            this.dispatchFormEvent('form-processing-started', {
                message: uploadingMessage,
            })
        },

        finish(error) {
            this.error = error
            this.tusUpload = null
            this.isUploading = false
            this.dispatchFormEvent('form-processing-finished')
        },

        dispatchFormEvent(name, detail = {}) {
            this.form?.dispatchEvent(
                new CustomEvent(name, { composed: true, cancelable: true, detail }),
            )
        },
    }
}
